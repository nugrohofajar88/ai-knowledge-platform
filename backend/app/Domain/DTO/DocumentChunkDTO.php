<?php

namespace App\Domain\DTO;

final readonly class DocumentChunkDTO
{
    public function __construct(
        public int $documentId,
        public int $chunkIndex,
        public int $pageNumber,
        public string $content,
        public ?int $id = null,
        public ?string $documentTitle = null,
        public ?int $tokenCount = null,
        public ?float $similarityScore = null,
    ) {}
}
