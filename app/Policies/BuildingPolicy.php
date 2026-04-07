<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Building;

class BuildingPolicy
{
    /**
     * View building list
     */
    public function viewAny(User $user)
    {
        return in_array($user->role->name, [
            'SUPER_ADMIN',
            'ADMIN'
        ]);
    }

    /**
     * View a single building
     */
    public function view(User $user, Building $building)
    {
        return in_array($user->role->name, [
            'SUPER_ADMIN',
            'ADMIN'
        ]);
    }

    /**
     * Create building
     */
    public function create(User $user)
    {
        return in_array($user->role->name, [
            'SUPER_ADMIN',
            'ADMIN'
        ]);
    }

    /**
     * Update building
     */
    public function update(User $user, Building $building)
    {
        return in_array($user->role->name, [
            'SUPER_ADMIN',
            'ADMIN'
        ]);
    }

    /**
     * Delete building
     */
    public function delete(User $user, Building $building)
    {
        return in_array($user->role->name, [
            'SUPER_ADMIN',
            'ADMIN'
        ]);
    }
}
