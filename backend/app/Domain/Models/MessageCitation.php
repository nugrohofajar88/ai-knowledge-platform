<?php

namespace App\Domain\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['message_id', 'document_chunk_id', 'document_id', 'similarity_score', 'page_number', 'snippet'])]
class MessageCitation extends Model
{
    protected function casts(): array
    {
        return [
            'similarity_score' => 'float',
        ];
    }

    /**
     * @return BelongsTo<Message, $this>
     */
    public function message(): BelongsTo
    {
        return $this->belongsTo(Message::class);
    }

    /**
     * @return BelongsTo<DocumentChunk, $this>
     */
    public function documentChunk(): BelongsTo
    {
        return $this->belongsTo(DocumentChunk::class);
    }

    /**
     * @return BelongsTo<Document, $this>
     */
    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }
}
