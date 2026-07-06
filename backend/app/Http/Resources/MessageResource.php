<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Domain\Models\Message
 */
class MessageResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'role' => $this->role->value,
            'content' => $this->content,
            'model' => $this->model,
            'prompt_version' => $this->prompt_version,
            'created_at' => $this->created_at,
            'citations' => CitationResource::collection($this->whenLoaded('citations')),
        ];
    }
}
