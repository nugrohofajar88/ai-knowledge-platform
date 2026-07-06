<?php

namespace App\Domain\DTO;

use App\Domain\Enums\DocumentStatus;

final readonly class DocumentDTO
{
    public function __construct(
        public int $id,
        public int $workspaceId,
        public string $title,
        public DocumentStatus $status,
        public ?int $pageCount,
        public ?string $errorMessage,
        public string $createdAt,
    ) {}

    /**
     * @return array{id: int, workspace_id: int, title: string, status: string, page_count: int|null, error_message: string|null, created_at: string}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'workspace_id' => $this->workspaceId,
            'title' => $this->title,
            'status' => $this->status->value,
            'page_count' => $this->pageCount,
            'error_message' => $this->errorMessage,
            'created_at' => $this->createdAt,
        ];
    }
}
