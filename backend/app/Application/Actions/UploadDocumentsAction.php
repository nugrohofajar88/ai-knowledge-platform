<?php

namespace App\Application\Actions;

use App\Application\Jobs\ChunkDocumentJob;
use App\Application\Jobs\EmbeddingDocumentJob;
use App\Application\Jobs\ExtractDocumentJob;
use App\Application\Services\ActivityLogger;
use App\Domain\Contracts\DocumentRepository;
use App\Domain\Contracts\StorageProvider;
use App\Domain\Enums\DocumentStatus;
use App\Domain\Models\Document;
use App\Domain\Models\User;
use App\Domain\Models\Workspace;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Str;

class UploadDocumentsAction
{
    public function __construct(
        private readonly DocumentRepository $documents,
        private readonly StorageProvider $storage,
        private readonly ActivityLogger $activity,
    ) {}

    /**
     * @param  UploadedFile[]  $files
     * @return Document[]
     */
    public function execute(Workspace $workspace, User $uploadedBy, array $files): array
    {
        $created = [];

        foreach ($files as $file) {
            $path = "documents/{$workspace->id}/".Str::uuid()->toString().'.pdf';
            $this->storage->put($path, file_get_contents($file->getRealPath()));

            $document = $this->documents->create([
                'workspace_id' => $workspace->id,
                'uploaded_by' => $uploadedBy->id,
                'title' => $file->getClientOriginalName(),
                'file_path' => $path,
                'disk' => 'supabase',
                'file_size' => $file->getSize(),
                'status' => DocumentStatus::Uploaded,
            ]);

            Bus::chain([
                new ExtractDocumentJob($document->id),
                new ChunkDocumentJob($document->id),
                new EmbeddingDocumentJob($document->id),
            ])->dispatch();

            $this->activity->log(
                workspaceId: $workspace->id,
                userId: $uploadedBy->id,
                action: 'document.uploaded',
                subjectType: Document::class,
                subjectId: $document->id,
            );

            $created[] = $document;
        }

        return $created;
    }
}
