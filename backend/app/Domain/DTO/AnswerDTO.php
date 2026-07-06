<?php

namespace App\Domain\DTO;

final readonly class AnswerDTO
{
    /**
     * @param  CitationDTO[]  $citations
     */
    public function __construct(
        public ChatResponseDTO $message,
        public array $citations,
    ) {}

    /**
     * @return array{message: array, citations: array[]}
     */
    public function toArray(): array
    {
        return [
            'message' => $this->message->toArray(),
            'citations' => array_map(fn (CitationDTO $citation) => $citation->toArray(), $this->citations),
        ];
    }
}
