<?php

namespace App\Application\Jobs;

use App\Domain\Contracts\PdfExtractor;
use App\Domain\Contracts\StorageProvider;
use App\Domain\Enums\DocumentStatus;
use App\Domain\Models\Document;
use App\Domain\Models\DocumentPage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class ExtractDocumentJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $documentId) {}

    public function handle(PdfExtractor $extractor, StorageProvider $storage): void
    {
        $document = Document::findOrFail($this->documentId);
        $document->update(['status' => DocumentStatus::Extracting]);

        $tempPath = tempnam(sys_get_temp_dir(), 'pdf_');
        file_put_contents($tempPath, $storage->get($document->file_path));

        try {
            $pages = $extractor->extract($tempPath);

            foreach ($pages as $pageNumber => $text) {
                DocumentPage::create([
                    'document_id' => $document->id,
                    'page_number' => $pageNumber,
                    'content' => $text,
                ]);
            }

            $document->update(['page_count' => count($pages)]);
        } finally {
            @unlink($tempPath);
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
