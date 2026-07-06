<?php

namespace App\Infrastructure\Persistence;

use App\Domain\Contracts\MessageRepository;
use App\Domain\DTO\ChatMessageDTO;
use App\Domain\Enums\MessageRole;
use App\Domain\Models\Message;
use Illuminate\Support\Collection;

class EloquentMessageRepository implements MessageRepository
{
    public function recentHistory(int $conversationId, int $limit): array
    {
        return Message::query()
            ->where('conversation_id', $conversationId)
            ->latest('id')
            ->limit($limit)
            ->get()
            ->reverse()
            ->map(fn (Message $message) => new ChatMessageDTO(
                role: $message->role->value,
                content: $message->content,
            ))
            ->values()
            ->all();
    }

    public function create(
        int $conversationId,
        MessageRole $role,
        string $content,
        ?string $model = null,
        ?string $promptVersion = null,
        ?array $usedDocumentIds = null,
    ): Message {
        return Message::create([
            'conversation_id' => $conversationId,
            'role' => $role,
            'content' => $content,
            'model' => $model,
            'prompt_version' => $promptVersion,
            'used_document_ids' => $usedDocumentIds,
        ]);
    }

    public function saveCitations(Message $message, array $citations): void
    {
        foreach ($citations as $citation) {
            $message->citations()->create([
                'document_chunk_id' => $citation->chunkId,
                'document_id' => $citation->document->id,
                'similarity_score' => $citation->similarityScore,
                'page_number' => $citation->pageNumber,
                'snippet' => $citation->snippet,
            ]);
        }
    }

    public function listByConversation(int $conversationId): Collection
    {
        return Message::query()
            ->where('conversation_id', $conversationId)
            ->with('citations.document')
            ->orderBy('id')
            ->get();
    }
}
