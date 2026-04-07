<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use App\Services\LogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Activity;

class UserApiController extends Controller
{
    public function index(Request $request)
    {
        $perPage = min(max((int) $request->integer('per_page', 10), 1), 100);
        $search = trim((string) $request->query('search', ''));
        $visitorRoleId = Role::query()->where('name', 'VISITOR')->value('id');

        $query = User::query()
            ->with([
                'role:id,name',
                'roles' => function ($roleQuery) {
                    $roleQuery
                        ->whereNull('roles.deleted_at')
                        ->orderBy('roles.name');
                },
                'roles.permissions' => function ($permissionQuery) {
                    $permissionQuery
                        ->whereNull('permissions.deleted_at')
                        ->orderBy('permissions.name');
                },
                'permissions' => function ($permissionQuery) {
                    $permissionQuery
                        ->whereNull('permissions.deleted_at')
                        ->orderBy('permissions.name');
                },
            ])
            ->latest('id');

        if ($visitorRoleId) {
            $query->where('role_id', '!=', $visitorRoleId);
        }

        if ($search !== '') {
            $query->where(function ($userQuery) use ($search) {
                $userQuery
                    ->where('name', 'like', '%' . $search . '%')
                    ->orWhere('email', 'like', '%' . $search . '%')
                    ->orWhereHas('roles', function ($roleQuery) use ($search) {
                        $roleQuery
                            ->whereNull('roles.deleted_at')
                            ->where('roles.name', 'like', '%' . $search . '%');
                    })
                    ->orWhereHas('permissions', function ($permissionQuery) use ($search) {
                        $permissionQuery
                            ->whereNull('permissions.deleted_at')
                            ->where('permissions.name', 'like', '%' . $search . '%');
                    })
                    ->orWhereHas('roles.permissions', function ($permissionQuery) use ($search) {
                        $permissionQuery
                            ->whereNull('permissions.deleted_at')
                            ->where('permissions.name', 'like', '%' . $search . '%');
                    });
            });
        }

        $users = $query->paginate($perPage);

        return response()->json([
            'status' => true,
            'data' => $users->getCollection()->map(fn(User $user) => $this->formatUser($user))->values(),
            'meta' => [
                'current_page' => $users->currentPage(),
                'last_page' => $users->lastPage(),
                'per_page' => $users->perPage(),
                'total' => $users->total(),
            ],
        ]);
    }

    public function createData()
    {
        $roles = Role::assignable()
            ->where('name', '!=', 'VISITOR')
            ->orderBy('name')
            ->get(['id', 'name']);

        return response()->json([
            'status' => true,
            'data' => [
                'roles' => $roles->map(function (Role $role) {
                    return [
                        'id' => $role->id,
                        'name' => $role->name,
                    ];
                })->values(),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                Rule::unique('users', 'email')->whereNull('deleted_at'),
            ],
            'password' => ['required', 'string', 'min:6'],
            'role_id' => [
                'required',
                Rule::exists('roles', 'id')->where(function ($query) {
                    $query->whereNull('deleted_at')->where('name', '!=', 'VISITOR');
                }),
            ],
        ]);

        $role = Role::assignable()->findOrFail((int) $validated['role_id']);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role_id' => $role->id,
        ]);

        $user->assignRole($role);

        LogService::log('Created', $user, [
            'name' => $user->name,
            'email' => $user->email,
            'role' => $role->name,
        ], 'medium');

        $user->load([
            'role:id,name',
            'roles.permissions',
            'permissions',
        ]);

        return response()->json([
            'status' => true,
            'message' => 'User added successfully.',
            'data' => $this->formatUser($user),
        ]);
    }

    public function update(Request $request, int $id)
    {
        $user = User::findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                Rule::unique('users', 'email')
                    ->ignore($id)
                    ->whereNull('deleted_at'),
            ],
            'password' => ['nullable', 'string', 'min:6'],
            'role_id' => [
                'required',
                Rule::exists('roles', 'id')->where(function ($query) {
                    $query->whereNull('deleted_at')->where('name', '!=', 'VISITOR');
                }),
            ],
        ]);

        $oldName = $user->name;
        $oldEmail = $user->email;
        $oldRole = optional($user->roles()->first())->name ?? optional($user->role)->name;

        $newRole = Role::assignable()->findOrFail((int) $validated['role_id']);

        $changes = [];

        if ($oldName !== $validated['name']) {
            $changes['name'] = ['from' => $oldName, 'to' => $validated['name']];
        }

        if ($oldEmail !== $validated['email']) {
            $changes['email'] = ['from' => $oldEmail, 'to' => $validated['email']];
        }

        if (!empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
            $changes['password'] = 'Changed';
        }

        $user->name = $validated['name'];
        $user->email = $validated['email'];

        if ($oldRole !== $newRole->name) {
            $user->syncRoles([$newRole]);
            $user->role_id = $newRole->id;

            $changes['role'] = [
                'from' => $oldRole,
                'to' => $newRole->name,
            ];
        } elseif ((int) $user->role_id !== (int) $newRole->id) {
            $user->role_id = $newRole->id;
            $user->syncRoles([$newRole]);
        }

        $user->save();

        if (!empty($changes)) {
            LogService::log('Updated', $user, $changes, 'high');
        }

        $user->load([
            'role:id,name',
            'roles.permissions',
            'permissions',
        ]);

        return response()->json([
            'status' => true,
            'message' => 'User updated successfully.',
            'data' => $this->formatUser($user),
        ]);
    }

    public function destroy(int $id)
    {
        $user = User::with(['role', 'roles'])->findOrFail($id);
        $roleName = optional($user->roles->first())->name ?? optional($user->role)->name;

        if ($roleName && Str::upper((string) $roleName) === 'VISITOR') {
            return response()->json([
                'status' => false,
                'message' => 'Visitor user cannot be deleted from admin panel.',
            ], 422);
        }

        LogService::log('Deleted', $user, [
            'name' => $user->name,
            'email' => $user->email,
        ], 'critical');

        $user->delete();

        return response()->json([
            'status' => true,
            'message' => 'User deleted successfully.',
        ]);
    }

    public function logs(Request $request, int $id)
    {
        $perPage = min(max((int) $request->integer('per_page', 20), 1), 100);
        User::withTrashed()->findOrFail($id);

        $logs = Activity::query()
            ->where('subject_type', User::class)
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

    private function formatUser(User $user): array
    {
        $roleModel = $user->roles->first();
        if (!$roleModel && $user->relationLoaded('role') && $user->role) {
            $roleModel = $user->role;
        }

        $permissionMap = [];
        foreach ($user->permissions as $permission) {
            $permissionMap[(int) $permission->id] = [
                'id' => $permission->id,
                'name' => $permission->name,
            ];
        }

        foreach ($user->roles as $role) {
            foreach ($role->permissions as $permission) {
                $permissionMap[(int) $permission->id] = [
                    'id' => $permission->id,
                    'name' => $permission->name,
                ];
            }
        }

        $permissions = collect(array_values($permissionMap))
            ->sortBy(fn($permission) => Str::lower((string) ($permission['name'] ?? '')))
            ->values();

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $roleModel
                ? [
                    'id' => $roleModel->id,
                    'name' => $roleModel->name,
                ]
                : null,
            'permissions' => $permissions,
            'permissions_count' => $permissions->count(),
            'created_at' => optional($user->created_at)->toISOString(),
        ];
    }

    private function formatLogDetails(Activity $log): string
    {
        $properties = $log->properties ? $log->properties->toArray() : [];

        $messageParts = [];

        if (isset($properties['name']['from'], $properties['name']['to'])) {
            $messageParts[] = sprintf(
                "Name changed from '%s' to '%s'",
                $properties['name']['from'],
                $properties['name']['to']
            );
        } elseif (isset($properties['name']) && is_string($properties['name'])) {
            $messageParts[] = 'Name: ' . $properties['name'];
        } elseif (isset($properties['attributes']['name']) && is_string($properties['attributes']['name'])) {
            $messageParts[] = 'Name: ' . $properties['attributes']['name'];
        }

        if (isset($properties['email']['from'], $properties['email']['to'])) {
            $messageParts[] = sprintf(
                "Email changed from '%s' to '%s'",
                $properties['email']['from'],
                $properties['email']['to']
            );
        } elseif (isset($properties['email']) && is_string($properties['email'])) {
            $messageParts[] = 'Email: ' . $properties['email'];
        } elseif (isset($properties['attributes']['email']) && is_string($properties['attributes']['email'])) {
            $messageParts[] = 'Email: ' . $properties['attributes']['email'];
        }

        if (isset($properties['role']['from'], $properties['role']['to'])) {
            $messageParts[] = sprintf(
                "Role changed from '%s' to '%s'",
                $properties['role']['from'],
                $properties['role']['to']
            );
        } elseif (isset($properties['role']) && is_string($properties['role'])) {
            $messageParts[] = 'Role: ' . $properties['role'];
        }

        if (isset($properties['password'])) {
            $messageParts[] = 'Password changed';
        }

        if (!empty($messageParts)) {
            return implode(' | ', $messageParts);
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
