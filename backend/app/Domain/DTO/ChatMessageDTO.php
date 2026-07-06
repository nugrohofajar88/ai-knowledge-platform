<?php

namespace App\Domain\DTO;

final readonly class ChatMessageDTO
{
    public function __construct(
        public string $role,
        public string $content,
    ) {}

    /**
     * @return array{role: string, content: string}
     */
    public function toArray(): array
    {
        return [
            'role' => $this->role,
            'content' => $this->content,
        ];
    }
}
