<?php

namespace App\Domain\DTO;

final readonly class ChatResponseDTO
{
    public function __construct(
        public string $content,
        public string $model,
        public ?int $tokensUsed = null,
    ) {}

    /**
     * @return array{content: string, model: string, tokens_used: int|null}
     */
    public function toArray(): array
    {
        return [
            'content' => $this->content,
            'model' => $this->model,
            'tokens_used' => $this->tokensUsed,
        ];
    }
}
