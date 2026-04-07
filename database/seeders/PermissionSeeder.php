<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        // Clear permission cache
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            'view permissions',
            'create permissions',
            'edit permissions',
            'delete permissions',

            'view roles',
            'create roles',
            'edit roles',
            'delete roles',

            'view users',
            'create users',
            'edit users',
            'delete users',

            'view buildings',
            'create buildings',
            'edit buildings',
            'delete buildings',

            'view blocks',
            'create blocks',
            'edit blocks',
            'delete blocks',

            'view floors',
            'create floors',
            'edit floors',
            'delete floors',

            'view departments',
            'create departments',
            'edit departments',
            'delete departments',

            'view officials',
            'create officials',
            'edit officials',
            'delete officials',

            'view data entry',
        ];

        foreach ($permissions as $permission) {
            Permission::updateOrCreate(
                ['name' => $permission, 'guard_name' => 'web']
            );
        }
    }
}
