<?php

namespace App\Infrastructure\Persistence;

use App\Domain\Contracts\DocumentRepository;
use App\Domain\Enums\DocumentStatus;
use App\Domain\Models\Document;
use Illuminate\Support\Collection;

class EloquentDocumentRepository implements DocumentRepository
{
    public function create(array $attributes): Document
    {
        return Document::create($attributes);
    }

    public function findOrFail(int $id): Document
    {
        return Document::findOrFail($id);
    }

    public function listByWorkspace(int $workspaceId): Collection
    {
        return Document::query()
            ->where('workspace_id', $workspaceId)
            ->latest()
            ->get();
    }

    public function updateStatus(Document $document, DocumentStatus $status, ?string $errorMessage = null): Document
    {
        $document->update([
            'status' => $status,
            'error_message' => $errorMessage,
        ]);

        return $document->fresh();
    }

    public function delete(Document $document): void
    {
        $document->delete();
    }
}
