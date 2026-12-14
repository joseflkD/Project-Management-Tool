<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;

/**
 * Members can see a project; only its owner (or an admin) can change or
 * delete it. Any signed-in user can create projects.
 */
class ProjectPolicy
{
    public function view(User $user, Project $project): bool
    {
        return $user->is_admin || $project->hasMember($user);
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Project $project): bool
    {
        return $user->is_admin || $project->owner_id === $user->id;
    }

    public function delete(User $user, Project $project): bool
    {
        return $this->update($user, $project);
    }
}
