<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;

/**
 * Members can see a project and, unless they're only viewers, work on its
 * tasks and labels; only its owner (or an admin) can change or
 * delete it, or add and remove people. Any signed-in user can create
 * projects, and members can leave.
 */
class ProjectPolicy
{
    public function view(User $user, Project $project): bool
    {
        return $user->is_admin || $project->hasMember($user);
    }

    /** Add and change its tasks, labels, comments and files. */
    public function contribute(User $user, Project $project): bool
    {
        return $user->is_admin || $project->hasEditor($user);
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

    public function addMember(User $user, Project $project): bool
    {
        return $this->update($user, $project);
    }

    /**
     * The owner (or an admin) can remove anyone but the owner; anyone else
     * can only remove themselves, i.e. leave.
     */
    public function removeMember(User $user, Project $project, User $member): bool
    {
        if ($member->id === $project->owner_id) {
            return false;
        }

        return $this->update($user, $project) || $member->is($user);
    }
}
