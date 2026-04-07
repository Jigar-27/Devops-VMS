<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Visit;

class VisitPolicy
{
    private function role(User $user)
    {
        return strtoupper(optional($user->role)->name ?? '');
    }

    public function viewAny(User $user)
    {
        return in_array($this->role($user), [
            'ADMIN',
            'SUPER_ADMIN',
            'AUTHORIZER',
            'VISITOR',
            'DATA ENTRY',
            'ASSISTANT'
        ]);
    }

    public function view(User $user, Visit $visit)
    {
        if (in_array($this->role($user), ['ADMIN', 'SUPER_ADMIN','VISITOR', 'DATA ENTRY'])) {
            return true;
        }

        return $user->id === $visit->visitor_id;
    }

    public function create(User $user)
    {
        return in_array($this->role($user), [
            'ADMIN',
            'SUPER_ADMIN',
            'VISITOR',
            'DATA ENTRY'
        ]);
    }

    public function update(User $user, Visit $visit)
    {
        if (in_array($this->role($user), ['ADMIN', 'SUPER_ADMIN', 'DATA ENTRY'])) {
            return true;
        }

        // Visitor → only own visit
        return $this->role($user) === 'VISITOR'
            && $user->id === $visit->visitor_id;
    }

    public function delete(User $user, Visit $visit)
    {
        return in_array($this->role($user), [
            'ADMIN',
            'SUPER_ADMIN'
        ]);
    }

    public function approve(User $user, Visit $visit)
    {
        return in_array($this->role($user), [
            'ADMIN',
            'SUPER_ADMIN',
            'AUTHORIZER',
            'DATA ENTRY',
            'ASSISTANT'
        ]);
    }

    public function allowEntry(User $user, Visit $visit)
    {
        return in_array($this->role($user), [
            'ADMIN',
            'SUPER_ADMIN',
            'AUTHORIZER',
            'DATA ENTRY',
            'ASSISTANT'
        ]);
    }
}
