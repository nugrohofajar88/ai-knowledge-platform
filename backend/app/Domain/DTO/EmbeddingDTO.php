<?php

namespace App\Domain\DTO;

final readonly class EmbeddingDTO
{
    /**
     * @param  float[]  $vector
     */
    public function __construct(
        public array $vector,
        public int $dimensions,
        public ?int $tokensUsed = null,
    ) {}
}
