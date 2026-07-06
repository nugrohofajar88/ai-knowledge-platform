<?php

namespace App\Application\Actions;

use App\Domain\Enums\WorkspaceRole;
use App\Domain\Models\User;
use App\Domain\Models\Workspace;
use App\Domain\Models\WorkspaceMember;
use Illuminate\Support\Facades\DB;

class RegisterUserAction
{
    public function execute(string $name, string $email, string $password): User
    {
        return DB::transaction(function () use ($name, $email, $password) {
            $user = User::create([
                'name' => $name,
                'email' => $email,
                'password' => $password,
            ]);

            $workspace = Workspace::create([
                'name' => "{$name}'s Workspace",
                'owner_id' => $user->id,
            ]);

            WorkspaceMember::create([
                'workspace_id' => $workspace->id,
                'user_id' => $user->id,
                'role' => WorkspaceRole::Owner,
            ]);

            return $user;
        });
    }
}
