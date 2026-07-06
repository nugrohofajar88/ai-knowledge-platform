<?php

namespace App\Application\Services;

use App\Domain\DTO\DocumentChunkDTO;

class ChunkerService
{
    /**
     * @param  array<int, string>  $pages  page number => extracted text
     * @return DocumentChunkDTO[]
     */
    public function chunk(int $documentId, array $pages, ?int $chunkSize = null, ?int $chunkOverlap = null): array
    {
        $chunkSize ??= (int) config('ai.chunk_size');
        $chunkOverlap ??= (int) config('ai.chunk_overlap');

        $chunks = [];
        $chunkIndex = 0;

        foreach ($pages as $pageNumber => $text) {
            $text = trim($text);

            if ($text === '') {
                continue;
            }

            $length = mb_strlen($text);
            $start = 0;

            while ($start < $length) {
                $piece = trim(mb_substr($text, $start, $chunkSize));

                if ($piece !== '') {
                    $chunks[] = new DocumentChunkDTO(
                        documentId: $documentId,
                        chunkIndex: $chunkIndex++,
                        pageNumber: (int) $pageNumber,
                        content: $piece,
                        tokenCount: mb_strlen($piece),
                    );
                }

                if ($start + $chunkSize >= $length) {
                    break;
                }

                $start += max(1, $chunkSize - $chunkOverlap);
            }
        }

        return $chunks;
    }
}
