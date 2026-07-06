<?php

namespace App\Infrastructure\VectorStore;

use App\Domain\Contracts\VectorStore;
use App\Domain\DTO\DocumentChunkDTO;
use App\Domain\Models\DocumentChunk;

class SupabaseVectorStore implements VectorStore
{
    public function upsert(string $collection, array $records): void
    {
        foreach ($records as $record) {
            DocumentChunk::query()
                ->whereKey($record['id'])
                ->update([
                    'embedding' => $this->toVectorLiteral($record['vector']),
                ]);
        }
    }

    public function search(string $collection, array $queryVector, int $topK, array $filters = []): array
    {
        $vectorLiteral = $this->toVectorLiteral($queryVector);

        $query = DocumentChunk::query()
            ->join('documents', 'documents.id', '=', 'document_chunks.document_id')
            ->whereNotNull('document_chunks.embedding');

        if (! empty($filters['workspace_id'])) {
            $query->where('documents.workspace_id', $filters['workspace_id']);
        }

        if (! empty($filters['document_ids'])) {
            $query->whereIn('document_chunks.document_id', $filters['document_ids']);
        }

        $rows = $query
            ->select('document_chunks.*', 'documents.title as document_title')
            ->selectRaw('1 - (document_chunks.embedding <=> ?) as similarity_score', [$vectorLiteral])
            ->orderByRaw('document_chunks.embedding <=> ?', [$vectorLiteral])
            ->limit($topK)
            ->get();

        return $rows->map(fn (DocumentChunk $row) => new DocumentChunkDTO(
            id: $row->id,
            documentId: $row->document_id,
            documentTitle: $row->getAttribute('document_title'),
            chunkIndex: $row->chunk_index,
            pageNumber: $row->page_number,
            content: $row->content,
            tokenCount: $row->token_count,
            similarityScore: (float) $row->getAttribute('similarity_score'),
        ))->all();
    }

    public function delete(string $collection, array $ids): void
    {
        DocumentChunk::query()->whereIn('id', $ids)->delete();
    }

    /**
     * @param  float[]  $vector
     */
    private function toVectorLiteral(array $vector): string
    {
        return '['.implode(',', array_map(floatval(...), $vector)).']';
    }
}
