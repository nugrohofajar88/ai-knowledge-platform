<?php

return [

    /*
    |--------------------------------------------------------------------------
    | AI Provider
    |--------------------------------------------------------------------------
    |
    | Which Domain\Contracts\AIProvider implementation to bind in
    | App\Providers\AIServiceProvider. Adding a new provider (OpenAI, Claude,
    | Ollama) never requires changing this key's consumers, only the binding
    | and, if needed, a new value here.
    |
    */

    'provider' => env('AI_PROVIDER', 'gemini'),

    /*
    |--------------------------------------------------------------------------
    | Models
    |--------------------------------------------------------------------------
    */

    'default_chat_model' => env('AI_DEFAULT_CHAT_MODEL', 'gemini-2.5-flash'),
    'advanced_chat_model' => env('AI_ADVANCED_CHAT_MODEL', 'gemini-2.5-pro'),
    'default_embedding_model' => env('AI_DEFAULT_EMBEDDING_MODEL', 'gemini-embedding-001'),
    'embedding_dimensions' => (int) env('AI_EMBEDDING_DIMENSIONS', 768),

    /*
    |--------------------------------------------------------------------------
    | Retrieval & Generation Tuning
    |--------------------------------------------------------------------------
    */

    'top_k' => (int) env('AI_TOP_K', 8),
    'temperature' => (float) env('AI_TEMPERATURE', 0.3),
    'max_context' => (int) env('AI_MAX_CONTEXT', 12000),
    'history_limit' => (int) env('AI_HISTORY_LIMIT', 10),

    /*
    |--------------------------------------------------------------------------
    | Chunking
    |--------------------------------------------------------------------------
    */

    'chunk_size' => (int) env('AI_CHUNK_SIZE', 800),
    'chunk_overlap' => (int) env('AI_CHUNK_OVERLAP', 150),

    /*
    |--------------------------------------------------------------------------
    | Prompt Versioning
    |--------------------------------------------------------------------------
    |
    | Selects which Domain\Contracts\PromptTemplate implementation
    | Application\Services\PromptBuilder resolves. Every generated message
    | stores the version that produced it (messages.prompt_version).
    |
    */

    'prompt_version' => env('AI_PROMPT_VERSION', 'v1'),

];
