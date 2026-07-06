<?php

namespace App\Domain\DTO;

final readonly class DocumentRefDTO
{
    public function __construct(
        public int $id,
        public string $title,
    ) {}

    /**
     * @return array{id: int, title: string}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
        ];
    }
}
