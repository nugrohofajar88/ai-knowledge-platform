<?php

namespace App\Domain\Contracts;

use App\Domain\DTO\CitationDTO;
use App\Domain\Enums\MessageRole;
use App\Domain\Models\Message;
use Illuminate\Support\Collection;

interface MessageRepository
{
    /**
     * Most recent messages of a conversation, oldest first, ready to feed
     * straight into PromptBuilder as conversation memory.
     *
     * @return \App\Domain\DTO\ChatMessageDTO[]
     */
    public function recentHistory(int $conversationId, int $limit): array;

    /**
     * @param  int[]|null  $usedDocumentIds
     */
    public function create(
        int $conversationId,
        MessageRole $role,
        string $content,
        ?string $model = null,
        ?string $promptVersion = null,
        ?array $usedDocumentIds = null,
    ): Message;

    /**
     * @param  CitationDTO[]  $citations
     */
    public function saveCitations(Message $message, array $citations): void;

    /**
     * @return Collection<int, Message>
     */
    public function listByConversation(int $conversationId): Collection;
}
