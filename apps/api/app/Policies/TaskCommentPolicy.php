<?php

namespace App\Policies;

use App\Models\TaskComment;
use App\Models\User;

/**
 * Anyone on the task's project can read comments, and everyone but viewers
 * can add them (TaskPolicy).
 * Only the author can change a comment; the author, the project's owner
 * and admins can delete it. Both only while they're on the project.
 */
class TaskCommentPolicy
{
    public function update(User $user, TaskComment $comment): bool
    {
        return $comment->user_id === $user->id && $comment->task->project->hasEditor($user);
    }

    public function delete(User $user, TaskComment $comment): bool
    {
        $project = $comment->task->project;

        return $user->is_admin
            || ($project->hasEditor($user) && ($comment->user_id === $user->id || $project->owner_id === $user->id));
    }
}
