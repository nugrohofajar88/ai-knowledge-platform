<?php

namespace App\Application\Jobs;

use App\Domain\Contracts\AIProvider;
use App\Domain\Contracts\VectorStore;
use App\Domain\Enums\DocumentStatus;
use App\Domain\Models\Document;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class EmbeddingDocumentJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $documentId) {}

    public function handle(AIProvider $ai, VectorStore $vectorStore): void
    {
        $document = Document::with('chunks')->findOrFail($this->documentId);
        $document->update(['status' => DocumentStatus::Embedding]);

        $records = [];

        foreach ($document->chunks as $chunk) {
            $embedding = $ai->embed($chunk->content);

            $records[] = [
                'id' => $chunk->id,
                'vector' => $embedding->vector,
                'metadata' => [
                    'document_id' => $document->id,
                    'page_number' => $chunk->page_number,
                ],
            ];
        }

        if ($records !== []) {
            $vectorStore->upsert('document_chunks', $records);
        }

        $document->update(['status' => DocumentStatus::Ready]);
    }

    public function failed(Throwable $exception): void
    {
        Document::whereKey($this->documentId)->update([
            'status' => DocumentStatus::Failed,
            'error_message' => $exception->getMessage(),
        ]);
    }
}
