<?php

return [
    'embeddings' => [
        'provider' => env('SFX_EMBEDDING_PROVIDER', 'none'),
        'model' => env('SFX_EMBEDDING_MODEL', 'text-embedding-3-small'),
        'dimensions' => (int) env('SFX_EMBEDDING_DIMENSIONS', 1536),
        'openai_api_key' => env('OPENAI_API_KEY'),
        'openai_base_url' => env('OPENAI_BASE_URL', 'https://api.openai.com/v1'),
    ],

    'rate_limits' => [
        'login_per_minute' => (int) env('SFX_LOGIN_RATE_LIMIT_PER_MINUTE', 5),
        'token_management_per_minute' => (int) env('SFX_TOKEN_MANAGEMENT_RATE_LIMIT_PER_MINUTE', 30),
        'library_per_minute' => (int) env('SFX_LIBRARY_RATE_LIMIT_PER_MINUTE', 120),
    ],
];
