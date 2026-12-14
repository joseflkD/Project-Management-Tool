<?php

namespace App\Policies;

use App\Models\Task;
use App\Models\User;

/**
 * Anyone on a task's project can see and update it, as on a team board.
 */
class TaskPolicy
{
    public function view(User $user, Task $task): bool
    {
        return $user->is_admin || $task->project->hasMember($user);
    }

    public function update(User $user, Task $task): bool
    {
        return $this->view($user, $task);
    }
}
