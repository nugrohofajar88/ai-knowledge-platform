<?php

namespace App\Domain\Contracts;

use App\Domain\Enums\DocumentStatus;
use App\Domain\Models\Document;
use Illuminate\Support\Collection;

interface DocumentRepository
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Document;

    public function findOrFail(int $id): Document;

    /**
     * @return Collection<int, Document>
     */
    public function listByWorkspace(int $workspaceId): Collection;

    public function updateStatus(Document $document, DocumentStatus $status, ?string $errorMessage = null): Document;

    public function delete(Document $document): void;
}
