<?php

namespace App\Policies;

use App\Models\TaskAttachment;
use App\Models\User;

/**
 * Anyone on the task's project can see its files, and everyone but viewers
 * can add them (TaskPolicy).
 * Removing one is for whoever added it and the project's owner, as long
 * as they're still on the project. Admins can do everything.
 * A comment's files are changed with the comment (TaskCommentPolicy).
 */
class TaskAttachmentPolicy
{
    public function delete(User $user, TaskAttachment $attachment): bool
    {
        if ($attachment->comment_id) {
            return false;
        }

        $project = $attachment->task->project;

        return $user->is_admin
            || ($project->hasEditor($user) && ($attachment->user_id === $user->id || $project->owner_id === $user->id));
    }
}
