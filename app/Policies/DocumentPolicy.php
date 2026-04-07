namespace App\Policies;

use App\Models\User;
use App\Models\Document;

class DocumentPolicy
{
    private function role(User $user)
    {
        return strtoupper(optional($user->role)->name ?? '');
    }

    // Allow view for assistant and data entry
    public function viewAny(User $user)
    {
        return in_array($this->role($user), [
            'ADMIN',
            'SUPER_ADMIN',
            'AUTHORIZER',
            'DATA ENTRY',
            'ASSISTANT'
        ]);
    }

    // Allow create only admin and super admin
    public function create(User $user)
    {
        return in_array($this->role($user), [
            'ADMIN',
            'SUPER_ADMIN',
            'AUTHORIZER'
        ]);
    }
}
