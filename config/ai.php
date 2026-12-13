<?php

return [
    'enabled' => env('AI_ENABLED', false),
    'provider' => env('AI_PROVIDER', 'disabled'),
    'api_key' => env('AI_API_KEY', ''),
    'model' => env('AI_MODEL', ''),
    'private_content_enabled' => env('AI_PRIVATE_CONTENT_ENABLED', false),
    'embedding_provider' => env('AI_EMBEDDING_PROVIDER', 'disabled'),
    'embedding_model' => env('AI_EMBEDDING_MODEL', ''),
    'limits' => [
        'prompt_chars' => 1000, 'context_chars' => 12000, 'output_chars' => 6000, 'output_tokens' => 800,
        'chat_output_chars' => 10000, 'chat_output_tokens' => 1600,
        'source_chars' => 20000, 'chunk_chars' => 1500, 'retrieved_chunks' => 5, 'document_bytes' => 5242880,
        'daily_calls' => env('AI_DAILY_CALLS', 200), 'account_daily_calls' => env('AI_ACCOUNT_DAILY_CALLS', 20),
        'public_daily_calls' => env('AI_PUBLIC_DAILY_CALLS', 10), 'questionnaire_answers' => 30,
    ],
];
