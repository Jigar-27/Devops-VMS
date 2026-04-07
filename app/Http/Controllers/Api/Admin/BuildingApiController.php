<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Building;
use App\Services\LogService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Activity;

class BuildingApiController extends Controller
{
    public function index(Request $request)
    {
        $perPage = min(max((int) $request->integer('per_page', 10), 1), 100);
        $search = trim((string) $request->query('search', ''));

        $query = Building::query()
            ->with([
                'creator:id,name',
                'updater:id,name',
            ])
            ->latest('id');

        if ($search !== '') {
            $query->where(function ($buildingQuery) use ($search) {
                $buildingQuery
                    ->where('name', 'like', '%' . $search . '%')
                    ->orWhereHas('creator', function ($creatorQuery) use ($search) {
                        $creatorQuery->where('name', 'like', '%' . $search . '%');
                    })
                    ->orWhereHas('updater', function ($updaterQuery) use ($search) {
                        $updaterQuery->where('name', 'like', '%' . $search . '%');
                    });
            });
        }

        $buildings = $query->paginate($perPage);

        return response()->json([
            'status' => true,
            'data' => $buildings->getCollection()->map(fn(Building $building) => $this->formatBuilding($building))->values(),
            'meta' => [
                'current_page' => $buildings->currentPage(),
                'last_page' => $buildings->lastPage(),
                'per_page' => $buildings->perPage(),
                'total' => $buildings->total(),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => [
                'required',
                Rule::unique('buildings', 'name')->whereNull('deleted_at'),
            ],
        ]);

        $actorId = optional($request->user())->id ?? optional(auth()->user())->id;

        $building = Building::create([
            'name' => $validated['name'],
            'created_by' => $actorId,
            'updated_by' => $actorId,
        ]);

        LogService::log('Created', $building, ['name' => $building->name], 'medium');

        $building->load(['creator:id,name', 'updater:id,name']);

        return response()->json([
            'status' => true,
            'message' => 'Building added successfully.',
            'data' => $this->formatBuilding($building),
        ]);
    }

    public function update(Request $request, int $id)
    {
        $building = Building::findOrFail($id);

        $validated = $request->validate([
            'name' => [
                'required',
                Rule::unique('buildings', 'name')->ignore($id)->whereNull('deleted_at'),
            ],
        ]);

        $oldName = $building->name;
        $actorId = optional($request->user())->id ?? optional(auth()->user())->id;

        $building->update([
            'name' => $validated['name'],
            'updated_by' => $actorId,
        ]);

        if ($oldName !== $validated['name']) {
            LogService::log(
                'Updated',
                $building,
                ['name' => ['from' => $oldName, 'to' => $validated['name']]],
                'high'
            );
        }

        $building->load(['creator:id,name', 'updater:id,name']);

        return response()->json([
            'status' => true,
            'message' => 'Building updated successfully.',
            'data' => $this->formatBuilding($building),
        ]);
    }

    public function destroy(int $id)
    {
        $building = Building::findOrFail($id);

        LogService::log('Deleted', $building, ['name' => $building->name], 'critical');
        $building->delete();

        return response()->json([
            'status' => true,
            'message' => 'Building deleted successfully.',
        ]);
    }

    public function logs(Request $request, int $id)
    {
        $perPage = min(max((int) $request->integer('per_page', 20), 1), 100);
        Building::withTrashed()->findOrFail($id);

        $logs = Activity::query()
            ->where('subject_type', Building::class)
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

    private function formatBuilding(Building $building): array
    {
        return [
            'id' => $building->id,
            'name' => $building->name,
            'created_by_name' => optional($building->creator)->name ?? '-',
            'updated_by_name' => optional($building->updater)->name ?? '-',
            'created_at' => optional($building->created_at)->toISOString(),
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

        if (isset($properties['attributes']['name']) && is_string($properties['attributes']['name'])) {
            return 'Name: ' . $properties['attributes']['name'];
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
