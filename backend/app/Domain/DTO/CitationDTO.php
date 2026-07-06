<?php

namespace App\Domain\DTO;

final readonly class CitationDTO
{
    public function __construct(
        public int $chunkId,
        public DocumentRefDTO $document,
        public int $pageNumber,
        public string $snippet,
        public float $similarityScore,
    ) {}

    /**
     * @return array{chunk_id: int, document: array{id: int, title: string}, page_number: int, snippet: string, similarity_score: float}
     */
    public function toArray(): array
    {
        return [
            'chunk_id' => $this->chunkId,
            'document' => $this->document->toArray(),
            'page_number' => $this->pageNumber,
            'snippet' => $this->snippet,
            'similarity_score' => $this->similarityScore,
        ];
    }
}
