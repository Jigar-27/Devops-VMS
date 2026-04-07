<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Official;

class OfficialPolicy
{
    public function viewAny(User $user)
    {
        // Only admins and superadmins can view officials
        return $user->can('view officials');
    }

    /**
     * Determine whether the user can view a specific official.
     */
    public function view(User $user, Official $official)
    {
        return $user->can('view officials');
    }

    /**
     * Determine whether the user can create officials.
     */
    public function create(User $user)
    {
        return $user->can('create officials');
    }

    /**
     * Determine whether the user can update officials.
     */
    public function update(User $user, Official $official)
    {
        return $user->can('edit officials');
    }

    /**
     * Determine whether the user can delete officials.
     */
    public function delete(User $user, Official $official)
    {
        return $user->can('delete officials');
    }
}
