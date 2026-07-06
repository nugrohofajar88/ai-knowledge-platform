<?php

namespace Tests\Unit;

use App\Application\Services\ChunkerService;
use Tests\TestCase;

class ChunkerServiceTest extends TestCase
{
    public function test_it_splits_long_page_text_into_overlapping_chunks(): void
    {
        $service = new ChunkerService;

        $chunks = $service->chunk(
            documentId: 1,
            pages: [1 => str_repeat('a', 25)],
            chunkSize: 10,
            chunkOverlap: 3,
        );

        $this->assertGreaterThan(1, count($chunks));

        foreach ($chunks as $index => $chunk) {
            $this->assertSame(1, $chunk->documentId);
            $this->assertSame(1, $chunk->pageNumber);
            $this->assertSame($index, $chunk->chunkIndex);
        }
    }

    public function test_it_keeps_chunks_scoped_to_their_own_page_number(): void
    {
        $service = new ChunkerService;

        $chunks = $service->chunk(
            documentId: 5,
            pages: [1 => 'short text page one', 2 => 'short text page two'],
            chunkSize: 100,
            chunkOverlap: 10,
        );

        $this->assertCount(2, $chunks);
        $this->assertSame(1, $chunks[0]->pageNumber);
        $this->assertSame(2, $chunks[1]->pageNumber);
    }

    public function test_it_skips_blank_pages(): void
    {
        $service = new ChunkerService;

        $chunks = $service->chunk(1, [1 => '   ', 2 => 'real content here']);

        $this->assertCount(1, $chunks);
        $this->assertSame(2, $chunks[0]->pageNumber);
    }
}
