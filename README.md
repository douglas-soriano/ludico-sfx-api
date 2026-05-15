# Ludico SFX API

A REST API for searching and accessing a sound effects library. Built with Laravel.

---

## Requirements

- PHP 8.1+
- PostgreSQL
- Node.js (for building frontend assets)

---

## Setup

```bash
cp .env.example .env
composer install
php artisan key:generate
php artisan migrate
npm install && npm run build
php artisan serve
```

---

## Authentication

All SFX endpoints require a Bearer token. To get one:

**POST** `/api/auth/login`

```json
{
  "email": "user@example.com",
  "password": "your-password"
}
```

Response:

```json
{
  "token": "your-api-token"
}
```

Use the token in the `Authorization` header for all requests:

```
Authorization: Bearer your-api-token
```

---

## Search Sounds

**GET** `/api/sfx/library`

Returns a paginated list of sound effects. Supports text search, filters, and semantic search.

### Query Parameters

| Parameter     | Type    | Required | Description                                       |
|---------------|---------|----------|---------------------------------------------------|
| `q`           | string  | No       | Search term (max 500 characters)                  |
| `category`    | string  | No       | Filter by category                                |
| `mood`        | string  | No       | Filter by mood                                    |
| `audio_type`  | string  | No       | Filter by audio type                              |
| `search_mode` | string  | No       | `text`, `semantic`, or `hybrid` (default: `text`) |
| `per_page`    | integer | No       | Results per page, 1–100 (default: 15)             |
| `page`        | integer | No       | Page number (default: 1)                          |

### Example Request

```
GET /api/sfx/library?q=rain&mood=calm&search_mode=hybrid&per_page=10
Authorization: Bearer your-api-token
```

### Example Response

```json
{
  "data": [
    {
      "id": "sfx_abc123",
      "title_pt": "Chuva suave",
      "description_pt": "Som de chuva leve em ambiente externo.",
      "canonical_category": "Nature",
      "subcategory": "Rain",
      "mood": "calm",
      "scene_fit": "relaxation, sleep, background",
      "audio_type": "ambient",
      "duration_seconds": 30.5,
      "preview_mp3_url": "https://...",
      "preview_ogg_url": "https://...",
      "waveform_json_url": "https://..."
    }
  ],
  "meta": {
    "total": 42,
    "per_page": 10,
    "current_page": 1
  }
}
```

### Notes

- Preview URLs are permanent URLs under the configured public sounds domain (`R2_PUBLIC_URL`, for example `https://sounds.useludico.com`) and do not expose Cloudflare R2 signed URL parameters.
- The `hybrid` search mode combines keyword and semantic matching for better results.
- Rate limiting applies to this endpoint.

---

## Other Endpoints

| Method | Path                    | Description           |
|--------|-------------------------|-----------------------|
| GET    | `/api/health`           | API health check      |
| GET    | `/api/auth/me`          | Get current user info |
| GET    | `/api/auth/tokens`      | List your API tokens  |
| POST   | `/api/auth/tokens`      | Create a new token    |
| DELETE | `/api/auth/tokens/{id}` | Revoke a token        |

---

## Running Tests

```bash
composer test
```
