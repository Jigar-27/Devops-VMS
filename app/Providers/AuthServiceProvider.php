<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;
use App\Models\User;
use App\Models\Block;
use App\Policies\BlockPolicy;
use App\Models\Visit;
use App\Policies\VisitPolicy;
use App\Models\Official;
use App\Policies\OfficialPolicy;
use App\Models\Building;
use App\Policies\BuildingPolicy;
use App\Models\Floor;
use App\Policies\FloorPolicy;
use App\Models\Department;
use App\Policies\DepartmentPolicy;
use Spatie\Permission\Models\Permission;
use App\Policies\PermissionPolicy;
use App\Models\Document;
use App\Policies\DocumentPolicy;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The policy mappings for the application.
     */
    protected $policies = [
        App\Models\Block::class => App\Policies\BlockPolicy::class,
        App\Models\Building::class => App\Policies\BuildingPolicy::class,
        App\Models\Department::class => App\Policies\DepartmentPolicy::class,
        App\Models\Floor::class => App\Policies\FloorPolicy::class,
        App\Models\Official::class => App\Policies\OfficialPolicy::class,
        App\Models\User::class => App\Policies\UserPolicy::class,
        App\Models\Role::class => App\Policies\RolePolicy::class,
        App\Models\Permission::class => App\Policies\PermissionPolicy::class,
        \App\Models\Visit::class => \App\Policies\VisitPolicy::class,
        \App\Models\Document::class => \App\Policies\DocumentPolicy::class,

    ];

    public function boot()
    {
        $this->registerPolicies();


        Gate::define('view-activity-logs', function ($user) {
            return $user->roles
                ->pluck('name')
                ->intersect(['ADMIN', 'SUPER_ADMIN'])
                ->isNotEmpty();
        });
    }
}