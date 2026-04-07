<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $role = Role::where('name', 'SUPER_ADMIN')->firstOrFail();

        $user = User::firstOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name'     => 'SUPER ADMIN',
                'password' => Hash::make('Admin@123'), // change in production
                'role_id'  => $role->id, // 🔴 REQUIRED
            ]
        );

        // Keep Spatie in sync
        if (! $user->hasRole($role->name)) {
            $user->assignRole($role);
        }
    }
}
