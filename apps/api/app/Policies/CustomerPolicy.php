<?php

namespace App\Policies;

use App\Models\User;

/**
 * Customers hold tax numbers and contact details, so nobody sees them until
 * an admin says so on the Users page: "view", or "edit" to add and change
 * them and their files. Deleting one, with its files, is for admins.
 */
class CustomerPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->customerAccess() !== 'none';
    }

    public function view(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->customerAccess() === 'edit';
    }

    public function update(User $user): bool
    {
        return $this->create($user);
    }

    public function delete(User $user): bool
    {
        return $user->is_admin;
    }
}
