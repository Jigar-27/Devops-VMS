<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        // Clear cached permissions
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // 🔹 Web guard roles (Admin / Staff / Visitor)
        $webRoles = [
            'SUPER_ADMIN',
            'ADMIN',
            'ASSISTANT',
            'DATA ENTRY',
            'VISITOR', // Only under web
        ];

        foreach ($webRoles as $roleName) {
            Role::firstOrCreate([
                'name' => $roleName,
                'guard_name' => 'web',
            ]);
        }

        // 🔹 Super admin permissions
        $superAdmin = Role::where('name', 'SUPER_ADMIN')
            ->where('guard_name', 'web')
            ->first();

        if ($superAdmin) {
            $superAdmin->syncPermissions(Permission::where('guard_name', 'web')->get());
        }
    }
}
