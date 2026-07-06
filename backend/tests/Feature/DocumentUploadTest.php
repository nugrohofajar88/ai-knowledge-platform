<?php

namespace Tests\Feature;

use App\Domain\Contracts\AIProvider;
use App\Domain\Contracts\PdfExtractor;
use App\Domain\DTO\ChatRequestDTO;
use App\Domain\DTO\ChatResponseDTO;
use App\Domain\DTO\EmbeddingDTO;
use App\Domain\Enums\DocumentStatus;
use App\Domain\Models\Document;
use App\Domain\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_uploading_a_pdf_runs_the_processing_pipeline_through_to_ready(): void
    {
        Storage::fake('supabase');

        // Extraction and embedding hit real external services (a PDF parser and
        // the Gemini API), so they're swapped for fakes here - this test verifies
        // the orchestration (status transitions, chunk persistence), not those
        // integrations themselves.
        $this->app->bind(PdfExtractor::class, fn () => new class implements PdfExtractor
        {
            public function extract(string $filePath): array
            {
                return [1 => 'Laravel is a web application framework with expressive, elegant syntax.'];
            }
        });

        $this->app->bind(AIProvider::class, fn () => new class implements AIProvider
        {
            public function embed(string $text): EmbeddingDTO
            {
                return new EmbeddingDTO(vector: array_fill(0, 768, 0.01), dimensions: 768);
            }

            public function chat(ChatRequestDTO $request): ChatResponseDTO
            {
                return new ChatResponseDTO('fake answer', $request->model);
            }

            public function summarize(string $text, array $options = []): string
            {
                return 'summary';
            }
        });

        $user = $this->registerAndGetUser();

        $file = UploadedFile::fake()->create('sample.pdf', 10, 'application/pdf');

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/documents', ['files' => [$file]])
            ->assertCreated();

        $document = Document::query()->firstOrFail();

        $this->assertSame(DocumentStatus::Ready, $document->status);
        $this->assertGreaterThan(0, $document->chunks()->count());
        $this->assertNotEmpty($document->chunks()->first()->embedding);
    }

    private function registerAndGetUser(): User
    {
        $this->postJson('/api/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertCreated();

        return User::where('email', 'test@example.com')->firstOrFail();
    }
}
