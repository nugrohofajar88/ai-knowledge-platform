<?php

namespace App\Application\Services;

use App\Domain\Contracts\AIProvider;
use App\Domain\Contracts\VectorStore;
use App\Domain\DTO\EmbeddingDTO;

class RetrievalService
{
    public function __construct(
        private readonly VectorStore $store,
        private readonly AIProvider $ai,
    ) {}

    /**
     * @param  int[]  $selectedDocumentIds
     * @return \App\Domain\DTO\DocumentChunkDTO[]
     */
    public function retrieve(
        int $workspaceId,
        EmbeddingDTO $queryEmbedding,
        array $selectedDocumentIds = [],
        ?int $topK = null,
    ): array {
        $topK ??= (int) config('ai.top_k');

        return $this->store->search('document_chunks', $queryEmbedding->vector, $topK, [
            'workspace_id' => $workspaceId,
            'document_ids' => $selectedDocumentIds,
        ]);
    }
}
