<?php

namespace App\Policies;

use App\Models\Label;
use App\Models\User;

/**
 * Everyone on the project but viewers can add labels
 * (ProjectPolicy::contribute) and rename or recolor them. Deleting one takes it off every task, so that's for the
 * project's owner and admins.
 */
class LabelPolicy
{
    public function update(User $user, Label $label): bool
    {
        return $user->is_admin || $label->project->hasEditor($user);
    }

    public function delete(User $user, Label $label): bool
    {
        return $user->is_admin || $label->project->owner_id === $user->id;
    }
}
