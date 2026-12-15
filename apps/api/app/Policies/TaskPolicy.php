<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;

/**
 * Anyone on a task's project can add, see and change its tasks, as on a
 * team board. Deleting is for whoever created the task and the project's
 * owner. Admins can do everything (the admin panel also uses this policy).
 */
class TaskPolicy
{
    /**
     * The API passes the project. The Filament admin panel asks without one,
     * and only admins can use the panel.
     */
    public function create(User $user, ?Project $project = null): bool
    {
        return $user->is_admin || ($project?->hasMember($user) ?? false);
    }

    public function view(User $user, Task $task): bool
    {
        return $user->is_admin || $task->project->hasMember($user);
    }

    public function update(User $user, Task $task): bool
    {
        return $this->view($user, $task);
    }

    public function delete(User $user, Task $task): bool
    {
        return $user->is_admin
            || $task->reporter_id === $user->id
            || $task->project->owner_id === $user->id;
    }
}
