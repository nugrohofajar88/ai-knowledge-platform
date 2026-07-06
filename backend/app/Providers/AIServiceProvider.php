<?php

namespace App\Providers;

use App\Domain\Contracts\AIProvider;
use App\Domain\Contracts\ConversationRepository;
use App\Domain\Contracts\DocumentRepository;
use App\Domain\Contracts\MessageRepository;
use App\Domain\Contracts\PdfExtractor;
use App\Domain\Contracts\PromptTemplate;
use App\Domain\Contracts\StorageProvider;
use App\Domain\Contracts\VectorStore;
use App\Infrastructure\AI\GeminiProvider;
use App\Infrastructure\Persistence\EloquentConversationRepository;
use App\Infrastructure\Persistence\EloquentDocumentRepository;
use App\Infrastructure\Persistence\EloquentMessageRepository;
use App\Infrastructure\Prompt\PromptTemplateV1;
use App\Infrastructure\Storage\SupabaseStorageProvider;
use App\Infrastructure\VectorStore\SupabaseVectorStore;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;

class AIServiceProvider extends ServiceProvider
{
    /**
     * Binds every Domain\Contracts interface to its current implementation
     * based on config/ai.php, config/vectorstore.php and
     * config/storage_provider.php. Adding a new provider (OpenAI, Qdrant,
     * R2, OCR, ...) means adding a class + a match arm here - nothing else
     * in the Application or Http layer changes.
     */
    public function register(): void
    {
        $this->app->bind(AIProvider::class, fn () => match (config('ai.provider')) {
            'gemini' => new GeminiProvider(
                apiKey: config('services.gemini.api_key'),
                baseUrl: config('services.gemini.base_url'),
            ),
            default => throw new InvalidArgumentException('Unsupported AI provider: '.config('ai.provider')),
        });

        $this->app->bind(VectorStore::class, fn () => match (config('vectorstore.driver')) {
            'supabase' => new SupabaseVectorStore,
            default => throw new InvalidArgumentException('Unsupported vector store driver: '.config('vectorstore.driver')),
        });

        $this->app->bind(StorageProvider::class, fn () => match (config('storage_provider.driver')) {
            'supabase' => new SupabaseStorageProvider,
            default => throw new InvalidArgumentException('Unsupported storage provider driver: '.config('storage_provider.driver')),
        });

        $this->app->bind(PdfExtractor::class, \App\Infrastructure\Pdf\SmalotPdfExtractor::class);

        $this->app->bind(PromptTemplate::class, fn () => match (config('ai.prompt_version')) {
            'v1' => new PromptTemplateV1,
            default => throw new InvalidArgumentException('Unsupported prompt version: '.config('ai.prompt_version')),
        });

        $this->app->bind(DocumentRepository::class, EloquentDocumentRepository::class);
        $this->app->bind(ConversationRepository::class, EloquentConversationRepository::class);
        $this->app->bind(MessageRepository::class, EloquentMessageRepository::class);
    }
}
