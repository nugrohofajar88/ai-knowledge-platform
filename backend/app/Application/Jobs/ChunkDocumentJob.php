<?php

namespace App\Application\Jobs;

use App\Application\Services\ChunkerService;
use App\Domain\Enums\DocumentStatus;
use App\Domain\Models\Document;
use App\Domain\Models\DocumentChunk;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class ChunkDocumentJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $documentId) {}

    public function handle(ChunkerService $chunker): void
    {
        $document = Document::with('pages')->findOrFail($this->documentId);
        $document->update(['status' => DocumentStatus::Chunking]);

        $pages = $document->pages->pluck('content', 'page_number')->all();

        foreach ($chunker->chunk($document->id, $pages) as $chunk) {
            DocumentChunk::create([
                'document_id' => $document->id,
                'chunk_index' => $chunk->chunkIndex,
                'page_number' => $chunk->pageNumber,
                'content' => $chunk->content,
                'token_count' => $chunk->tokenCount,
            ]);
        }
    }

    public function failed(Throwable $exception): void
    {
        Document::whereKey($this->documentId)->update([
            'status' => DocumentStatus::Failed,
            'error_message' => $exception->getMessage(),
        ]);
    }
}
