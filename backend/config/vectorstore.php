<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Vector Store Driver
    |--------------------------------------------------------------------------
    |
    | Which Domain\Contracts\VectorStore implementation to bind in
    | App\Providers\AIServiceProvider. Supported out of the box: "supabase"
    | (pgvector). Future drivers (Qdrant, Pinecone) plug in the same way.
    |
    */

    'driver' => env('VECTOR_STORE_DRIVER', 'supabase'),

];
