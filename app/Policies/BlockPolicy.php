<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Block;

class BlockPolicy
{
    public function viewAny(User $user)
    {
       return in_array(strtoupper($user->role->name), [
            'ADMIN',
            'SUPER_ADMIN'
        ]);
    }

    public function view(User $user, Block $block)
    {
        return $user->can('view blocks');
    }

    public function create(User $user)
    {
        return $user->can('create blocks');
    }

    public function update(User $user, Block $block)
    {
        return $user->can('edit blocks');
    }

    public function delete(User $user, Block $block)
    {
        return $user->can('delete blocks');
    }
}
