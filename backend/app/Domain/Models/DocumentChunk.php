<?php

namespace App\Domain\Models;

use App\Domain\Casts\Vector;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['document_id', 'chunk_index', 'page_number', 'content', 'token_count', 'embedding'])]
class DocumentChunk extends Model
{
    protected function casts(): array
    {
        return [
            'embedding' => Vector::class,
        ];
    }

    /**
     * @return BelongsTo<Document, $this>
     */
    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }
}
