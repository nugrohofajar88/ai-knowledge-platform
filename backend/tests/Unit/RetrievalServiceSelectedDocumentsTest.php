<?php

namespace Tests\Unit;

use App\Application\Services\RetrievalService;
use App\Domain\Contracts\AIProvider;
use App\Domain\Contracts\VectorStore;
use App\Domain\DTO\ChatRequestDTO;
use App\Domain\DTO\ChatResponseDTO;
use App\Domain\DTO\DocumentChunkDTO;
use App\Domain\DTO\EmbeddingDTO;
use Tests\TestCase;

class RetrievalServiceSelectedDocumentsTest extends TestCase
{
    public function test_it_forwards_selected_document_ids_and_workspace_scope_to_the_vector_store(): void
    {
        config(['ai.top_k' => 4]);

        $expectedChunk = new DocumentChunkDTO(documentId: 9, chunkIndex: 0, pageNumber: 1, content: 'hello');

        $vectorStore = new class($expectedChunk) implements VectorStore
        {
            public array $searches = [];

            public function __construct(private DocumentChunkDTO $chunk) {}

            public function upsert(string $collection, array $records): void {}

            public function search(string $collection, array $queryVector, int $topK, array $filters = []): array
            {
                $this->searches[] = compact('collection', 'queryVector', 'topK', 'filters');

                return [$this->chunk];
            }

            public function delete(string $collection, array $ids): void {}
        };

        $service = new RetrievalService($vectorStore, $this->fakeAIProvider());

        $result = $service->retrieve(
            workspaceId: 7,
            queryEmbedding: new EmbeddingDTO(vector: [0.1, 0.2], dimensions: 2),
            selectedDocumentIds: [9, 10],
        );

        $this->assertSame([$expectedChunk], $result);
        $this->assertCount(1, $vectorStore->searches);
        $this->assertSame('document_chunks', $vectorStore->searches[0]['collection']);
        $this->assertSame([0.1, 0.2], $vectorStore->searches[0]['queryVector']);
        $this->assertSame(4, $vectorStore->searches[0]['topK']);
        $this->assertSame(['workspace_id' => 7, 'document_ids' => [9, 10]], $vectorStore->searches[0]['filters']);
    }

    public function test_it_defaults_document_ids_to_an_empty_list_when_none_selected(): void
    {
        $vectorStore = new class implements VectorStore
        {
            public array $searches = [];

            public function upsert(string $collection, array $records): void {}

            public function search(string $collection, array $queryVector, int $topK, array $filters = []): array
            {
                $this->searches[] = $filters;

                return [];
            }

            public function delete(string $collection, array $ids): void {}
        };

        $service = new RetrievalService($vectorStore, $this->fakeAIProvider());
        $service->retrieve(1, new EmbeddingDTO([0.1], 1));

        $this->assertSame([], $vectorStore->searches[0]['document_ids']);
    }

    private function fakeAIProvider(): AIProvider
    {
        return new class implements AIProvider
        {
            public function embed(string $text): EmbeddingDTO
            {
                return new EmbeddingDTO([], 0);
            }

            public function chat(ChatRequestDTO $request): ChatResponseDTO
            {
                return new ChatResponseDTO('', '');
            }

            public function summarize(string $text, array $options = []): string
            {
                return '';
            }
        };
    }
}
