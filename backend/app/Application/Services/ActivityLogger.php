<?php

namespace App\Application\Services;

use App\Domain\Models\ActivityLog;

class ActivityLogger
{
    /**
     * @param  array<string, mixed>  $meta
     */
    public function log(
        int $workspaceId,
        ?int $userId,
        string $action,
        ?string $subjectType = null,
        ?int $subjectId = null,
        array $meta = [],
    ): void {
        ActivityLog::create([
            'workspace_id' => $workspaceId,
            'user_id' => $userId,
            'action' => $action,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'meta' => $meta,
        ]);
    }
}
