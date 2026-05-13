---
paths:
  - "tests/**"
---

# Testing Rules

## API Tests (PHPUnit / Laravel)

Run: `composer test` or `php artisan test`.

Place tests in `tests/Feature/{Domain}/`.

**Pattern**: extend a `{Domain}TestCase` base class that handles auth and shared setup.

```php
class CreateBookTest extends BooksTestCase
{
    public function test_creates_book_successfully(): void
    {
        $response = $this->actingAs($this->user)
            ->postJson('/api/books', [...]);

        $response->assertStatus(201)
            ->assertJsonStructure(['status', 'success', 'message', 'data']);
    }
}
```

- Test the API surface (HTTP status, response envelope, DB state).
- Use factories (`Book::factory()`, `User::factory()`).
- Do **not** mock repositories in feature tests; use a test database.
- One test class per endpoint or closely related group of endpoints.
- Test names should read as plain sentences: `test_returns_404_when_book_not_found`.

## General Rules

- Write failing tests before implementing a new feature.
- Commit tests separately from implementation when possible.
- Do not modify tests to make them pass; fix the implementation instead.
- Run the relevant subset of tests after changes: `php artisan test --filter=BookTest`.
