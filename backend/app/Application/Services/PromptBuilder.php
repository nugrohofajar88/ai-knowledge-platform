<?php

namespace App\Application\Services;

use App\Domain\Contracts\PromptTemplate;
use App\Domain\DTO\ChatRequestDTO;
use App\Domain\DTO\DocumentChunkDTO;

class PromptBuilder
{
    public function __construct(
        private readonly PromptTemplate $template,
    ) {}

    /**
     * @param  DocumentChunkDTO[]  $contextChunks
     * @param  \App\Domain\DTO\ChatMessageDTO[]  $history
     */
    public function build(string $question, array $contextChunks, array $history, string $model): ChatRequestDTO
    {
        $maxContext = (int) config('ai.max_context');

        $messages = $this->template->chatPrompt(
            $question,
            $this->fitWithinBudget($contextChunks, $maxContext),
            $history,
        );

        return new ChatRequestDTO(
            messages: $messages,
            model: $model,
            temperature: (float) config('ai.temperature'),
            maxContext: $maxContext,
        );
    }

    /**
     * @param  DocumentChunkDTO[]  $chunks
     * @return DocumentChunkDTO[]
     */
    private function fitWithinBudget(array $chunks, int $maxContext): array
    {
        $budget = $maxContext;
        $selected = [];

        foreach ($chunks as $chunk) {
            $length = mb_strlen($chunk->content);

            if ($selected !== [] && $length > $budget) {
                break;
            }

            $selected[] = $chunk;
            $budget -= $length;
        }

        return $selected;
    }
}
