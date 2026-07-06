<?php

namespace App\Application\Actions;

use App\Application\Services\ActivityLogger;
use App\Domain\Contracts\DocumentRepository;
use App\Domain\Contracts\StorageProvider;
use App\Domain\Models\Document;
use App\Domain\Models\User;

class DeleteDocumentAction
{
    public function __construct(
        private readonly DocumentRepository $documents,
        private readonly StorageProvider $storage,
        private readonly ActivityLogger $activity,
    ) {}

    public function execute(Document $document, User $actor): void
    {
        $this->storage->delete($document->file_path);
        $this->documents->delete($document);

        $this->activity->log(
            workspaceId: $document->workspace_id,
            userId: $actor->id,
            action: 'document.deleted',
            subjectType: Document::class,
            subjectId: $document->id,
        );
    }
}
