<?php

namespace Tests\Unit;

use App\Domain\Contracts\AIProvider;
use App\Domain\Contracts\PromptTemplate;
use App\Domain\Contracts\StorageProvider;
use App\Domain\Contracts\VectorStore;
use App\Infrastructure\AI\GeminiProvider;
use App\Infrastructure\Prompt\PromptTemplateV1;
use App\Infrastructure\Storage\SupabaseStorageProvider;
use App\Infrastructure\VectorStore\SupabaseVectorStore;
use Tests\TestCase;

class AIServiceProviderBindingTest extends TestCase
{
    public function test_it_resolves_gemini_as_the_default_ai_provider(): void
    {
        $this->assertInstanceOf(GeminiProvider::class, $this->app->make(AIProvider::class));
    }

    public function test_it_resolves_supabase_as_the_default_vector_store(): void
    {
        $this->assertInstanceOf(SupabaseVectorStore::class, $this->app->make(VectorStore::class));
    }

    public function test_it_resolves_supabase_as_the_default_storage_provider(): void
    {
        $this->assertInstanceOf(SupabaseStorageProvider::class, $this->app->make(StorageProvider::class));
    }

    public function test_it_resolves_prompt_template_v1_by_default(): void
    {
        $this->assertInstanceOf(PromptTemplateV1::class, $this->app->make(PromptTemplate::class));
    }
}
