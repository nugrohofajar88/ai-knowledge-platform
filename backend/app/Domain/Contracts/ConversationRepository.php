<?php

namespace App\Domain\Contracts;

use App\Domain\Models\Conversation;
use Illuminate\Support\Collection;

interface ConversationRepository
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Conversation;

    public function findOrFail(int $id): Conversation;

    /**
     * @return Collection<int, Conversation>
     */
    public function listByWorkspace(int $workspaceId): Collection;

    public function delete(Conversation $conversation): void;
}
