<?php

namespace App\Policies;

use App\Models\User;
use Spatie\Permission\Models\Role;
use Illuminate\Auth\Access\Response;

class RolePolicy
{
    public function viewAny(User $authUser)
    {
        return $authUser->can('view roles');
    }

    public function create(User $authUser)
    {
        return $authUser->can('create roles');
    }

    public function update(User $authUser, Role $role)
    {
        return $authUser->can('edit roles');
    }

    public function delete(User $authUser, Role $role)
    {
        return $authUser->can('delete roles');
    }
}
