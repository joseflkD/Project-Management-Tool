<?php

namespace App\Policies;

use App\Models\TaskAttachment;
use App\Models\User;

/**
 * Anyone on the task's project can add files and see them (TaskPolicy).
 * Removing one is for whoever added it and the project's owner, as long
 * as they're still on the project. Admins can do everything.
 */
class TaskAttachmentPolicy
{
    public function delete(User $user, TaskAttachment $attachment): bool
    {
        $project = $attachment->task->project;

        return $user->is_admin
            || ($project->hasMember($user) && ($attachment->user_id === $user->id || $project->owner_id === $user->id));
    }
}
