<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;

/**
 * Members can see a project; only its owner (or an admin) can change or
 * delete it, or add and remove people. Any signed-in user can create
 * projects, and members can leave.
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
