<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use App\Services\LogService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Activity;

class RoleApiController extends Controller
{
    public function index(Request $request)
    {
        $perPage = min(max((int) $request->integer('per_page', 10), 1), 100);
        $search = trim((string) $request->query('search', ''));

        $query = Role::query()
            ->with(['permissions' => function ($permissionQuery) {
                $permissionQuery
                    ->whereNull('permissions.deleted_at')
                    ->orderBy('permissions.name');
            }])
            ->latest('id');

        if ($search !== '') {
            $query->where(function ($roleQuery) use ($search) {
                $roleQuery
                    ->where('name', 'like', '%' . $search . '%')
                    ->orWhereHas('permissions', function ($permissionQuery) use ($search) {
                        $permissionQuery
                            ->whereNull('permissions.deleted_at')
                            ->where('permissions.name', 'like', '%' . $search . '%');
                    });
            });
        }

        $roles = $query->paginate($perPage);

        return response()->json([
            'status' => true,
            'data' => $roles->getCollection()->map(fn(Role $role) => $this->formatRole($role))->values(),
            'meta' => [
                'current_page' => $roles->currentPage(),
                'last_page' => $roles->lastPage(),
                'per_page' => $roles->perPage(),
                'total' => $roles->total(),
            ],
        ]);
    }

    public function createData()
    {
        $permissions = Permission::query()
            ->whereNull('deleted_at')
            ->orderBy('name')
            ->get(['id', 'name']);

        return response()->json([
            'status' => true,
            'data' => [
                'permissions' => $permissions->map(function (Permission $permission) {
                    return [
                        'id' => $permission->id,
                        'name' => $permission->name,
                    ];
                })->values(),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => [
                'required',
                Rule::unique('roles', 'name')->whereNull('deleted_at'),
            ],
            'permission_ids' => ['nullable', 'array'],
            'permission_ids.*' => [
                'integer',
                Rule::exists('permissions', 'id')->where(function ($query) {
                    $query->whereNull('deleted_at');
                }),
            ],
        ]);

        $role = Role::create([
            'name' => $validated['name'],
            'guard_name' => 'web',
        ]);

        $permissionIds = collect($validated['permission_ids'] ?? [])->map(fn($id) => (int) $id)->values()->all();
        if (!empty($permissionIds)) {
            $role->syncPermissions($permissionIds);
        }

        $permissionNames = Permission::query()
            ->whereIn('id', $permissionIds)
            ->pluck('name')
            ->values()
            ->all();

        LogService::log('Created', $role, [
            'name' => $role->name,
            'permissions' => $permissionNames,
            'permissions_count' => count($permissionNames),
        ], 'medium');

        $role->load(['permissions' => function ($permissionQuery) {
            $permissionQuery
                ->whereNull('permissions.deleted_at')
                ->orderBy('permissions.name');
        }]);

        return response()->json([
            'status' => true,
            'message' => 'Role added successfully.',
            'data' => $this->formatRole($role),
        ]);
    }

    public function update(Request $request, int $id)
    {
        $role = Role::findOrFail($id);

        $validated = $request->validate([
            'name' => [
                'required',
                Rule::unique('roles', 'name')->ignore($id)->whereNull('deleted_at'),
            ],
            'permission_ids' => ['nullable', 'array'],
            'permission_ids.*' => [
                'integer',
                Rule::exists('permissions', 'id')->where(function ($query) {
                    $query->whereNull('deleted_at');
                }),
            ],
        ]);

        $oldName = $role->name;
        $oldPermissions = $role->permissions()
            ->whereNull('permissions.deleted_at')
            ->pluck('name')
            ->sort()
            ->values()
            ->toArray();

        $permissionIds = collect($validated['permission_ids'] ?? [])->map(fn($permissionId) => (int) $permissionId)->values()->all();

        $role->update([
            'name' => $validated['name'],
        ]);
        $role->syncPermissions($permissionIds);

        $newPermissions = $role->refresh()->permissions()
            ->whereNull('permissions.deleted_at')
            ->pluck('name')
            ->sort()
            ->values()
            ->toArray();

        $changes = [];
        if ($oldName !== $validated['name']) {
            $changes['name'] = ['from' => $oldName, 'to' => $validated['name']];
        }

        $addedPermissions = array_values(array_diff($newPermissions, $oldPermissions));
        $removedPermissions = array_values(array_diff($oldPermissions, $newPermissions));

        if (!empty($addedPermissions)) {
            $changes['permissions_added'] = $addedPermissions;
        }

        if (!empty($removedPermissions)) {
            $changes['permissions_removed'] = $removedPermissions;
        }

        if (!empty($changes)) {
            LogService::log('Updated', $role, $changes, 'high');
        }

        $role->load(['permissions' => function ($permissionQuery) {
            $permissionQuery
                ->whereNull('permissions.deleted_at')
                ->orderBy('permissions.name');
        }]);

        return response()->json([
            'status' => true,
            'message' => 'Role updated successfully.',
            'data' => $this->formatRole($role),
        ]);
    }

    public function destroy(int $id)
    {
        $role = Role::findOrFail($id);

        if (Str::upper((string) $role->name) === 'VISITOR') {
            return response()->json([
                'status' => false,
                'message' => 'Visitor role cannot be deleted.',
            ], 422);
        }

        LogService::log('Deleted', $role, ['name' => $role->name], 'critical');
        $role->delete();

        return response()->json([
            'status' => true,
            'message' => 'Role deleted successfully.',
        ]);
    }

    public function logs(Request $request, int $id)
    {
        $perPage = min(max((int) $request->integer('per_page', 20), 1), 100);
        Role::withTrashed()->findOrFail($id);

        $logs = Activity::query()
            ->where('subject_type', Role::class)
            ->where('subject_id', $id)
            ->with('causer')
            ->latest()
            ->paginate($perPage);

        return response()->json([
            'status' => true,
            'data' => $logs->getCollection()->map(function (Activity $log) use ($request) {
                return [
                    'id' => $log->id,
                    'action' => Str::title(Str::afterLast((string) $log->description, ' ')),
                    'description' => $log->description,
                    'details' => $this->formatLogDetails($log),
                    'actor_name' => $this->resolveActorName($log, $request->user()),
                    'created_at' => optional($log->created_at)->toISOString(),
                ];
            })->values(),
            'meta' => [
                'current_page' => $logs->currentPage(),
                'last_page' => $logs->lastPage(),
                'per_page' => $logs->perPage(),
                'total' => $logs->total(),
            ],
        ]);
    }

    private function formatRole(Role $role): array
    {
        $permissions = $role->permissions
            ->map(function ($permission) {
                return [
                    'id' => $permission->id,
                    'name' => $permission->name,
                ];
            })
            ->values();

        return [
            'id' => $role->id,
            'name' => $role->name,
            'permissions' => $permissions,
            'permissions_count' => $permissions->count(),
            'created_at' => optional($role->created_at)->toISOString(),
        ];
    }

    private function formatLogDetails(Activity $log): string
    {
        $properties = $log->properties ? $log->properties->toArray() : [];

        if (isset($properties['name']['from'], $properties['name']['to'])) {
            return sprintf(
                "Name changed from '%s' to '%s'",
                $properties['name']['from'],
                $properties['name']['to']
            );
        }

        if (isset($properties['name']) && is_string($properties['name'])) {
            return 'Name: ' . $properties['name'];
        }

        $addedPermissions = $properties['permissions_added'] ?? null;
        $removedPermissions = $properties['permissions_removed'] ?? null;

        $messageParts = [];
        if (is_array($addedPermissions) && !empty($addedPermissions)) {
            $messageParts[] = 'Permissions added: ' . implode(', ', $addedPermissions);
        }
        if (is_array($removedPermissions) && !empty($removedPermissions)) {
            $messageParts[] = 'Permissions removed: ' . implode(', ', $removedPermissions);
        }

        if (!empty($messageParts)) {
            return implode(' | ', $messageParts);
        }

        if (isset($properties['attributes']['name']) && is_string($properties['attributes']['name'])) {
            return 'Name: ' . $properties['attributes']['name'];
        }

        if (isset($properties['permissions']) && is_array($properties['permissions'])) {
            return 'Permissions: ' . implode(', ', $properties['permissions']);
        }

        return (string) $log->description;
    }

    private function resolveActorName(Activity $log, $requestUser): string
    {
        if ($log->causer && !empty($log->causer->name)) {
            return (string) $log->causer->name;
        }

        $roleName = null;
        if ($requestUser && method_exists($requestUser, 'getRoleNames')) {
            $roleName = $requestUser->getRoleNames()->first();
        }

        if (!$roleName && $requestUser && method_exists($requestUser, 'role')) {
            $roleName = optional($requestUser->role)->name;
        }

        $baseRole = $roleName ? Str::upper(str_replace('_', ' ', (string) $roleName)) : 'SUPER ADMIN';

        return $baseRole . ' / Mobile App';
    }
}
