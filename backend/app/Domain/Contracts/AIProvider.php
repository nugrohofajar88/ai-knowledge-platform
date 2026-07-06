<?php

namespace App\Domain\Contracts;

use App\Domain\DTO\ChatRequestDTO;
use App\Domain\DTO\ChatResponseDTO;
use App\Domain\DTO\EmbeddingDTO;

interface AIProvider
{
    public function embed(string $text): EmbeddingDTO;

    public function chat(ChatRequestDTO $request): ChatResponseDTO;

    public function summarize(string $text, array $options = []): string;
}
