<?php

namespace App\Domain\Contracts;

interface VectorStore
{
    /**
     * @param  array<int, array{id: int, vector: float[], metadata: array<string, mixed>}>  $records
     */
    public function upsert(string $collection, array $records): void;

    /**
     * @param  float[]  $queryVector
     * @param  array<string, mixed>  $filters
     * @return \App\Domain\DTO\DocumentChunkDTO[]
     */
    public function search(string $collection, array $queryVector, int $topK, array $filters = []): array;

    /**
     * @param  int[]  $ids
     */
    public function delete(string $collection, array $ids): void;
}
