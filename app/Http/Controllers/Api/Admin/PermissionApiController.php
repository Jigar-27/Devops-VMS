<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Services\LogService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Spatie\Activitylog\Models\Activity;
use Illuminate\Support\Str;

class PermissionApiController extends Controller
{
    public function index(Request $request)
    {
        $perPage = min(max((int) $request->integer('per_page', 10), 1), 100);
        $search = trim((string) $request->query('search', ''));

        $query = Permission::query()->latest('id');

        if ($search !== '') {
            $query->where('name', 'like', '%' . $search . '%');
        }

        $permissions = $query->paginate($perPage);

        return response()->json([
            'status' => true,
            'data' => $permissions->getCollection()->map(function (Permission $permission) {
                return [
                    'id' => $permission->id,
                    'name' => $permission->name,
                    'created_at' => optional($permission->created_at)->toISOString(),
                ];
            })->values(),
            'meta' => [
                'current_page' => $permissions->currentPage(),
                'last_page' => $permissions->lastPage(),
                'per_page' => $permissions->perPage(),
                'total' => $permissions->total(),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => [
                'required',
                Rule::unique('permissions')->whereNull('deleted_at'),
            ],
        ]);

        $permission = Permission::create([
            'name' => $validated['name'],
            'guard_name' => 'web',
        ]);

        LogService::log('Created', $permission, ['name' => $permission->name], 'medium');

        return response()->json([
            'status' => true,
            'message' => 'Permission added successfully.',
            'data' => [
                'id' => $permission->id,
                'name' => $permission->name,
                'created_at' => optional($permission->created_at)->toISOString(),
            ],
        ]);
    }

    public function update(Request $request, int $id)
    {
        $permission = Permission::findOrFail($id);

        $validated = $request->validate([
            'name' => [
                'required',
                Rule::unique('permissions')->ignore($id)->whereNull('deleted_at'),
            ],
        ]);

        $oldName = $permission->name;

        $permission->update([
            'name' => $validated['name'],
        ]);

        if ($oldName !== $validated['name']) {
            LogService::log(
                'Updated',
                $permission,
                ['name' => ['from' => $oldName, 'to' => $validated['name']]],
                'high'
            );
        }

        return response()->json([
            'status' => true,
            'message' => 'Permission updated successfully.',
            'data' => [
                'id' => $permission->id,
                'name' => $permission->name,
                'created_at' => optional($permission->created_at)->toISOString(),
            ],
        ]);
    }

    public function destroy(int $id)
    {
        $permission = Permission::findOrFail($id);

        LogService::log('Deleted', $permission, ['name' => $permission->name], 'critical');
        $permission->delete();

        return response()->json([
            'status' => true,
            'message' => 'Permission deleted successfully.',
        ]);
    }

    public function logs(Request $request, int $id)
    {
        $perPage = min(max((int) $request->integer('per_page', 20), 1), 100);
        Permission::withTrashed()->findOrFail($id);

        $logs = Activity::query()
            ->where('subject_type', Permission::class)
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

    private function formatLogDetails(Activity $log): string
    {
        $properties = $log->properties ? $log->properties->toArray() : [];

        if (isset($properties['name']) && is_string($properties['name'])) {
            return 'Name: ' . $properties['name'];
        }

        if (isset($properties['attributes']['name']) && is_string($properties['attributes']['name'])) {
            return 'Name: ' . $properties['attributes']['name'];
        }

        if (isset($properties['name']['from'], $properties['name']['to'])) {
            return sprintf(
                "Name changed from '%s' to '%s'",
                $properties['name']['from'],
                $properties['name']['to']
            );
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
