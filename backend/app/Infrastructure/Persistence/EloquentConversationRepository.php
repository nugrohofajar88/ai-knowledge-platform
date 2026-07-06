<?php

namespace App\Infrastructure\Persistence;

use App\Domain\Contracts\ConversationRepository;
use App\Domain\Models\Conversation;
use Illuminate\Support\Collection;

class EloquentConversationRepository implements ConversationRepository
{
    public function create(array $attributes): Conversation
    {
        return Conversation::create($attributes);
    }

    public function findOrFail(int $id): Conversation
    {
        return Conversation::findOrFail($id);
    }

    public function listByWorkspace(int $workspaceId): Collection
    {
        return Conversation::query()
            ->where('workspace_id', $workspaceId)
            ->latest()
            ->get();
    }

    public function delete(Conversation $conversation): void
    {
        $conversation->delete();
    }
}
