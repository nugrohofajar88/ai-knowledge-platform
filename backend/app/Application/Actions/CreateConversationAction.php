<?php

namespace App\Application\Actions;

use App\Domain\Contracts\ConversationRepository;
use App\Domain\Models\Conversation;
use App\Domain\Models\User;
use App\Domain\Models\Workspace;

class CreateConversationAction
{
    public function __construct(
        private readonly ConversationRepository $conversations,
    ) {}

    public function execute(Workspace $workspace, User $user, ?string $title = null): Conversation
    {
        return $this->conversations->create([
            'workspace_id' => $workspace->id,
            'user_id' => $user->id,
            'title' => $title,
        ]);
    }
}
