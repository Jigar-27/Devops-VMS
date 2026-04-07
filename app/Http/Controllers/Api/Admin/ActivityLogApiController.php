<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Activity;

class ActivityLogApiController extends Controller
{
    public function index(Request $request, string $module, int $id)
    {
        $perPage = min(max((int) $request->integer('per_page', 10), 1), 100);
        $modelClass = $this->resolveModelClass($module);

        $modelClass::withTrashed()->findOrFail($id);

        $logs = Activity::query()
            ->where('subject_type', $modelClass)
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

    private function resolveModelClass(string $module): string
    {
        $map = [
            'users' => \App\Models\User::class,
            'visitors' => \App\Models\User::class,
            'roles' => \App\Models\Role::class,
            'permissions' => \App\Models\Permission::class,
            'officials' => \App\Models\Official::class,
            'departments' => \App\Models\Department::class,
            'floors' => \App\Models\Floor::class,
            'blocks' => \App\Models\Block::class,
            'buildings' => \App\Models\Building::class,
            'documents' => \App\Models\Document::class,
        ];

        if (!isset($map[$module])) {
            abort(404, "Module {$module} not found.");
        }

        return $map[$module];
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

        $addedPermissions = $properties['permissions_added'] ?? null;
        $removedPermissions = $properties['permissions_removed'] ?? null;

        if (is_array($addedPermissions) && !empty($addedPermissions)) {
            $messageParts[] = 'Permissions added: ' . implode(', ', $addedPermissions);
        }
        if (is_array($removedPermissions) && !empty($removedPermissions)) {
            $messageParts[] = 'Permissions removed: ' . implode(', ', $removedPermissions);
        }

        if (isset($properties['permissions']) && is_array($properties['permissions'])) {
            $messageParts[] = 'Permissions: ' . implode(', ', $properties['permissions']);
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
