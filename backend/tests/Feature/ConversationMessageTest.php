<?php

namespace Tests\Feature;

use App\Domain\Contracts\AIProvider;
use App\Domain\Contracts\VectorStore;
use App\Domain\DTO\ChatRequestDTO;
use App\Domain\DTO\ChatResponseDTO;
use App\Domain\DTO\DocumentChunkDTO;
use App\Domain\DTO\EmbeddingDTO;
use App\Domain\Models\Conversation;
use App\Domain\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConversationMessageTest extends TestCase
{
    use RefreshDatabase;

    public function test_asking_a_question_persists_the_answer_with_nested_citations_and_forwards_selected_documents(): void
    {
        $capturedFilters = null;

        // Real retrieval requires Postgres + pgvector; here VectorStore is swapped
        // for a fake so this test can verify the orchestration and response shape
        // (citation nesting, document_ids passthrough) independent of the database.
        $this->app->bind(VectorStore::class, function () use (&$capturedFilters) {
            return new class($capturedFilters) implements VectorStore
            {
                public function __construct(private mixed &$capturedFilters) {}

                public function upsert(string $collection, array $records): void {}

                public function search(string $collection, array $queryVector, int $topK, array $filters = []): array
                {
                    $this->capturedFilters = $filters;

                    return [
                        new DocumentChunkDTO(
                            documentId: 42,
                            chunkIndex: 0,
                            pageNumber: 3,
                            content: 'Laravel handles routing through the routes/web.php and routes/api.php files.',
                            id: 100,
                            documentTitle: 'Laravel Docs.pdf',
                            similarityScore: 0.87,
                        ),
                    ];
                }

                public function delete(string $collection, array $ids): void {}
            };
        });

        $this->app->bind(AIProvider::class, fn () => new class implements AIProvider
        {
            public function embed(string $text): EmbeddingDTO
            {
                return new EmbeddingDTO(vector: [0.1, 0.2], dimensions: 2);
            }

            public function chat(ChatRequestDTO $request): ChatResponseDTO
            {
                return new ChatResponseDTO('Routing is handled via routes/web.php and routes/api.php.', $request->model);
            }

            public function summarize(string $text, array $options = []): string
            {
                return 'summary';
            }
        });

        $this->postJson('/api/register', [
            'name' => 'Test User',
            'email' => 'chat@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertCreated();

        $user = User::where('email', 'chat@example.com')->firstOrFail();

        $conversation = Conversation::create([
            'workspace_id' => $user->defaultWorkspace()->id,
            'user_id' => $user->id,
            'title' => 'Test conversation',
        ]);

        $response = $this->actingAs($user, 'sanctum')->postJson(
            "/api/conversations/{$conversation->id}/messages",
            ['content' => 'How does routing work?', 'document_ids' => [42]],
        );

        $response->assertCreated();
        $response->assertJsonPath('data.message.content', 'Routing is handled via routes/web.php and routes/api.php.');
        $response->assertJsonPath('data.citations.0.document.id', 42);
        $response->assertJsonPath('data.citations.0.document.title', 'Laravel Docs.pdf');
        $response->assertJsonPath('data.citations.0.page_number', 3);
        $response->assertJsonPath('data.citations.0.similarity_score', 0.87);

        $this->assertSame([42], $capturedFilters['document_ids']);
        $this->assertDatabaseCount('messages', 2);
        $this->assertDatabaseCount('message_citations', 1);
    }
}
