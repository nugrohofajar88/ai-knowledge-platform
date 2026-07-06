<?php

namespace App\Domain\Contracts;

use App\Domain\DTO\ChatMessageDTO;

interface PromptTemplate
{
    public function systemPrompt(): string;

    /**
     * @param  \App\Domain\DTO\DocumentChunkDTO[]  $contextChunks
     * @param  ChatMessageDTO[]  $history
     * @return ChatMessageDTO[]
     */
    public function chatPrompt(string $question, array $contextChunks, array $history): array;
}
