<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Floor;

class FloorPolicy
{
    /**
     * View floor list
     */
    public function viewAny(User $user)
    {
        return in_array($user->role->name, [
            'SUPER_ADMIN',
            'ADMIN'
        ]);
    }

    /**
     * View single floor
     */
    public function view(User $user, Floor $floor)
    {
        return in_array($user->role->name, [
            'SUPER_ADMIN',
            'ADMIN'
        ]);
    }

    /**
     * Create floor
     */
    public function create(User $user)
    {
        return in_array($user->role->name, [
            'SUPER_ADMIN',
            'ADMIN'
        ]);
    }

    /**
     * Update floor
     */
    public function update(User $user, Floor $floor)
    {
        return in_array($user->role->name, [
            'SUPER_ADMIN',
            'ADMIN'
        ]);
    }

    /**
     * Delete floor
     */
    public function delete(User $user, Floor $floor)
    {
        return in_array($user->role->name, [
            'SUPER_ADMIN',
            'ADMIN'
        ]);
    }
}
