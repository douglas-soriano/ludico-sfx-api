# Lúdico SFX API

![Lúdico SFX API](docs/assets/readme-cover.jpg)

A Laravel API for indexing, storing, and searching a sound-effects library using **semantic search**, **hybrid ranking**, and **pgvector**.

This project was built as the sound provider for **Lúdico**, an AI-assisted storytelling platform that transforms books into audiovisual experiences. The SFX API is responsible for making sound assets searchable by meaning, not only by exact keywords.

![Lúdico Usage](docs/assets/ludico-usage-sfx.png)

Learn more about Lúdico [here](https://github.com/douglas-soriano/ludico-ai-app-presentation).

---

## Overview

Traditional keyword search works poorly for sound effects.

A user may search for:

> "tense background for a chase scene"

…but the asset may be described as:

> “fast urban percussion with suspenseful mood”

This API solves that gap by embedding sound metadata into vector space and retrieving the closest matches using cosine similarity.

The system supports:

- text search
- semantic vector search
- hybrid search
- scoped API tokens
- Cloudflare R2 asset storage
- batch embedding generation
- graceful fallback when embeddings are unavailable

---

## Architecture

```txt
CSV catalog + audio files
        │
        ▼
Manifest generation
        │
        ▼
Cloudflare R2 upload
        │
        ▼
PostgreSQL metadata import
        │
        ▼
OpenAI embedding generation
        │
        ▼
pgvector semantic search
        │
        ▼
REST API consumed by Lúdico
````

### Main components

```txt
app/
  Console/Commands/
    sfx:generate-manifest
    sfx:upload
    sfx:import
    sfx:embed
    sfx:audit-storage

  Http/
    Controllers/
    Requests/
    Resources/

  Services/
    Sfx/
      Search
      Embedding
      Import
      Upload
      Storage

  Models/
    SfxAsset
    User
```

The application keeps controllers thin and moves the core behavior into service classes and interfaces. This makes the search, embedding, storage, and import logic easier to test and replace.

---

## AI / Data Pipeline

The sound library is processed offline before being served by the API.

```txt
1. Generate manifest
   Validates local files, computes hashes, resolves storage keys.

2. Upload assets
   Streams originals, previews, and waveform files to Cloudflare R2.

3. Import metadata
   Upserts asset records into PostgreSQL.

4. Generate embeddings
   Converts curated sound descriptions into OpenAI embeddings.

5. Search
   Compares query embeddings against stored asset vectors using pgvector.
```

Each sound asset has a curated embedding text field built from metadata such as:

* title
* description
* tags
* category
* mood
* scene fit
* audio characteristics

The embeddings are generated with `text-embedding-3-small` and stored as `vector(1536)` columns in PostgreSQL.

---

## Search Modes

The API supports three search strategies.

| Mode       | Description                                                                     |
| ---------- | ------------------------------------------------------------------------------- |
| `text`     | Keyword matching across title, description, tags, category, and filename        |
| `semantic` | Vector similarity search using pgvector cosine distance                         |
| `hybrid`   | Semantic ranking for embedded assets with text fallback for non-embedded assets |

Example:

```http
GET /api/sfx/library?q=rain&mood=calm&search_mode=hybrid&per_page=10
Authorization: Bearer your-api-token
```

---

## Vector Search

Semantic search uses PostgreSQL + pgvector.

At query time:

1. The user query is embedded.
2. The query vector is compared against stored asset vectors.
3. Results are ordered by cosine distance.

Simplified SQL shape:

```sql
SELECT *,
       embedding_vector <=> '[...]'::vector AS distance
FROM sfx_assets
WHERE embedding_vector IS NOT NULL
ORDER BY embedding_vector <=> '[...]'::vector
LIMIT 20;
```

The project uses an `IVFFlat` index with `vector_cosine_ops` for approximate nearest-neighbor search.

---

## Hybrid Search and Fallbacks

The API is designed to keep working even when semantic search is unavailable.

Fallback cases:

* SQLite local environment → text search
* missing pgvector support → text search
* OpenAI API timeout/error → text search
* asset without embedding → included through text fallback in hybrid mode

This keeps the endpoint available instead of failing the request when the embedding provider is down.

---

## Embedding Freshness

The import pipeline tracks whether an embedding is stale.

Each asset stores a hash of the text used to generate its embedding:

```txt
embedding_text_hash = sha256(embedding_text_pt)
```

When metadata changes, the hash changes. The importer detects the mismatch, clears the old vector, and the next embedding run regenerates only the stale records.

```txt
metadata updated
      │
      ▼
hash mismatch detected
      │
      ▼
embedding_vector = null
      │
      ▼
sfx:embed regenerates only missing vectors
```

This avoids recomputing the entire library while preventing stale vectors from silently degrading search quality.

---

## Technical Decisions

| Decision              | Reason                                                                 |
| --------------------- | ---------------------------------------------------------------------- |
| Laravel               | Fast API development, clean service boundaries, strong testing support |
| PostgreSQL + pgvector | Keeps metadata and vector search in the same database                  |
| OpenAI embeddings     | Reliable hosted embedding model with simple integration                |
| Cloudflare R2         | S3-compatible object storage for audio files and previews              |
| Sanctum               | Simple scoped token authentication for API consumers                   |
| CLI pipeline          | Safer for large batch operations and easier to rerun partially         |
| Provider interface    | Embedding provider can be swapped without changing search logic        |

---

## Main Endpoint

### `GET /api/sfx/library`

Returns a paginated list of sound effects.

Query parameters:

| Parameter     | Type    | Description                     |
| ------------- | ------- | ------------------------------- |
| `q`           | string  | Search query                    |
| `category`    | string  | Filter by category              |
| `mood`        | string  | Filter by mood                  |
| `audio_type`  | string  | Filter by audio type            |
| `search_mode` | string  | `text`, `semantic`, or `hybrid` |
| `per_page`    | integer | Results per page                |
| `page`        | integer | Page number                     |

Example response:

![Lúdico SFX API Response](docs/assets/api-response.png)

---

## Stack

| Layer         | Technology                      |
| ------------- | ------------------------------- |
| Backend       | Laravel / PHP 8.3               |
| Database      | PostgreSQL                      |
| Vector Search | pgvector                        |
| Embeddings    | OpenAI `text-embedding-3-small` |
| Storage       | Cloudflare R2                   |
| Auth          | Laravel Sanctum                 |
| Tests         | PHPUnit / Laravel Test Suite    |

---

## Running Tests

```bash
composer test
```

The test suite runs without external services by using SQLite and mocked storage/providers.

Covered areas include:

* API authentication
* token scopes
* text search
* semantic fallback behavior
* import pipeline behavior
* response formatting
