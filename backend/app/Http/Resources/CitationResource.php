<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Domain\Models\MessageCitation
 */
class CitationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'chunk_id' => $this->document_chunk_id,
            'document' => [
                'id' => $this->document_id,
                'title' => $this->document?->title,
            ],
            'page_number' => $this->page_number,
            'snippet' => $this->snippet,
            'similarity_score' => $this->similarity_score,
        ];
    }
}
