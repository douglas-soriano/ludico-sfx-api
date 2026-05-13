---
paths:
  - "app/**/*.php"
  - "routes/**"
  - "database/**"
  - "bootstrap/**/*.php"
  - "config/**/*.php"
---

# Backend Architecture Rules (Laravel / PHP)

## Folder Structure

```
app/
  Http/
    Controllers/{Domain}/       # thin controllers only
    Requests/{Domain}/          # FormRequest validation
    Resources/{Domain}/         # API resources (response shape)
    Traits/ApiResponse.php      # response helpers
  Services/{Domain}/            # business logic (action classes)
    Interfaces/
  Repositories/                 # persistence only
    Interfaces/
  Models/                       # Eloquent models (minimal logic)
  Enums/                        # all status/type enums
  DataTransferObjects/{Domain}/ # DTOs (immutable, fromRequest factory)
  ValueObjects/                 # validated domain primitives
  Jobs/                         # background jobs (orchestrate services)
```

## Controller Pattern

Controllers are thin. They:
1. Receive input via injected FormRequest (auto-validated).
2. Build a DTO from the request.
3. Delegate to a service.
4. Format with an API Resource.
5. Return via `ApiResponse` trait helpers.

Wrap the body in `try/catch (Throwable $e)`. Map known exceptions first.

```php
public function store(CreateBookRequest $request): JsonResponse
{
    try {
        $book = $this->service->create($request->user(), CreateBookData::fromRequest($request));
        return $this->success(BookResource::make($book), 201);
    } catch (ModelNotFoundException) {
        return $this->error('Not found.', 404);
    } catch (Throwable $e) {
        return $this->error($e->getMessage());
    }
}
```

## API Response Envelope

Always use the `ApiResponse` trait — never return raw arrays.

```json
{ "status": 200, "success": true, "message": "...", "data": {} }
{ "status": 200, "success": true, "message": "...", "meta": { "pagination": {} }, "items": [] }
{ "status": 422, "success": false, "message": "...", "error_code": "...", "errors": {} }
```

## Services

- One class = one action or one entity lifecycle (CRUD is acceptable in one class).
- Verb-based naming: `CreateBook`, `UploadBookFile`, `EpubExtractor`, `BookService`.
- Never put business logic in controllers, routes, or jobs.
- Services may call other services and repositories.
- Split when a class exceeds ~300 lines or has distinct dependency sets.

## Repository Pattern

Repositories isolate persistence. They must not contain business logic.

Every repository must have an interface in `Interfaces/`.

Standard interface:

```php
public function find(int|string $id, array $relationships = []): ?Model;
public function findBy(array $criteria, array $relationships = []): Collection;
public function save(Model $entity): Model;
public function update(int|string $id, array $data): Model;  // whitelist fields
public function delete(int|string $id): void;
```

**Do not** add ad-hoc methods like `findById`, `findBySlug`, `findByProductCode`. Use `find()` or `findBy(['column' => $value])`.

Naming:
- `findBy*` / `findByOrFail` → single record or null/throws.
- `listBy*` / `getBy*` → collection.
- `save(entity)` → persist new or updated.
- `update(id, data)` → whitelist-safe partial update.
- `delete(id)` → soft or hard delete.

## DTOs

Immutable. No business logic. Factory via `fromRequest(FormRequest): static`.

```php
readonly class CreateBookData
{
    public function __construct(
        public string $title,
        public Language $language,
    ) {}

    public static function fromRequest(CreateBookRequest $request): static
    {
        return new static(
            title: $request->validated('title'),
            language: new Language($request->validated('language')),
        );
    }
}
```

## Interfaces

Every Service and Repository must have an interface in an `Interfaces/` subfolder. Register bindings in `AppServiceProvider`. Consumers depend on interfaces, never on concrete classes.

## Jobs

Jobs orchestrate services, just like controllers orchestrate services on the request path.

- `handle()` reads like a semantic description of the process.
- Inject dependencies via `handle()` parameters (Laravel IoC resolves them).
- Never put business logic directly inside a job.
- `failed(Throwable $e)`: update minimum required state via direct model access (no DI).
- Set `$tries` and `$timeout` explicitly.

## PHP Code Style

**Imports**: always `use` at the top; never fully qualified inline.

**Named arguments** for calls with more than one parameter:
```php
$this->service->create(
    userId: $request->user()->id,
    data: CreateBookData::fromRequest($request),
);
```

## Logging

Use class prefix + minimal structured context.

```php
Log::info('[BookService] Creating book', ['user_id' => $user->id]);
```

- `info`: lifecycle steps.
- `warning`: unexpected but recoverable.
- `error`: failures that stop a flow.

Never log secrets, tokens, raw file contents, or full payloads.

## Anti-patterns (Forbidden)

- Generic service names: `ImageService`, `ProcessingService`, `UtilityService`.
- Business logic in routes, controllers, or jobs.
- God classes with multiple responsibilities.
- Fully qualified class names inline in method signatures.
- Repositories with ad-hoc query methods (`find_by_id`, `find_by_slug`).
