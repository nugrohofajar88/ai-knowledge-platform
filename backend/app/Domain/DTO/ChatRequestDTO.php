<?php

namespace App\Domain\DTO;

final readonly class ChatRequestDTO
{
    /**
     * @param  ChatMessageDTO[]  $messages
     */
    public function __construct(
        public array $messages,
        public string $model,
        public float $temperature,
        public int $maxContext,
    ) {}
}
