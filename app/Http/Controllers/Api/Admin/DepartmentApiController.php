<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Building;
use App\Models\Department;
use App\Models\Floor;
use App\Services\LogService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Spatie\Activitylog\Models\Activity;

class DepartmentApiController extends Controller
{
    public function index(Request $request)
    {
        $perPage = min(max((int) $request->integer('per_page', 10), 1), 100);
        $search = trim((string) $request->query('search', ''));

        $query = Department::query()
            ->with([
                'floors' => function ($floorQuery) {
                    $floorQuery->with(['block' => function ($blockQuery) {
                        $blockQuery->with(['buildings:id,name']);
                    }]);
                },
                'creator:id,name',
                'updater:id,name',
            ])
            ->latest('id');

        if ($search !== '') {
            $query->where(function ($departmentQuery) use ($search) {
                $departmentQuery
                    ->where('name', 'like', '%' . $search . '%')
                    ->orWhereHas('floors', function ($floorQuery) use ($search) {
                        $floorQuery
                            ->where('name', 'like', '%' . $search . '%')
                            ->orWhereHas('block', function ($blockQuery) use ($search) {
                                $blockQuery
                                    ->where('name', 'like', '%' . $search . '%')
                                    ->orWhereHas('buildings', function ($buildingQuery) use ($search) {
                                        $buildingQuery->where('name', 'like', '%' . $search . '%');
                                    });
                            });
                    })
                    ->orWhereHas('creator', function ($creatorQuery) use ($search) {
                        $creatorQuery->where('name', 'like', '%' . $search . '%');
                    })
                    ->orWhereHas('updater', function ($updaterQuery) use ($search) {
                        $updaterQuery->where('name', 'like', '%' . $search . '%');
                    });
            });
        }

        $departments = $query->paginate($perPage);

        return response()->json([
            'status' => true,
            'data' => $departments->getCollection()->map(fn(Department $department) => $this->formatDepartment($department))->values(),
            'meta' => [
                'current_page' => $departments->currentPage(),
                'last_page' => $departments->lastPage(),
                'per_page' => $departments->perPage(),
                'total' => $departments->total(),
            ],
        ]);
    }

    public function createData()
    {
        $floors = Floor::query()
            ->whereNull('deleted_at')
            ->with(['block' => function ($blockQuery) {
                $blockQuery->with(['buildings:id,name']);
            }])
            ->orderBy('name')
            ->get(['id', 'name', 'block_id']);

        return response()->json([
            'status' => true,
            'data' => [
                'floors' => $floors->map(function (Floor $floor) {
                    return [
                        'id' => $floor->id,
                        'name' => $floor->name,
                        'block' => $floor->block
                            ? [
                                'id' => $floor->block->id,
                                'name' => $floor->block->name,
                                'buildings' => $floor->block->buildings
                                    ->map(function (Building $building) {
                                        return [
                                            'id' => $building->id,
                                            'name' => $building->name,
                                        ];
                                    })
                                    ->values(),
                            ]
                            : null,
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
                Rule::unique('departments', 'name')->whereNull('deleted_at'),
            ],
            'floor_ids' => ['required', 'array', 'min:1'],
            'floor_ids.*' => [
                'integer',
                Rule::exists('floors', 'id')->where(function ($query) {
                    $query->whereNull('deleted_at');
                }),
            ],
        ]);

        $actorId = optional($request->user())->id ?? optional(auth()->user())->id;
        $floorIds = collect($validated['floor_ids'])->map(fn($id) => (int) $id)->values()->all();

        $department = Department::create([
            'name' => $validated['name'],
            'created_by' => $actorId,
            'updated_by' => $actorId,
        ]);
        $department->floors()->sync($floorIds);

        $floorNames = Floor::query()
            ->whereIn('id', $floorIds)
            ->orderBy('name')
            ->pluck('name')
            ->values()
            ->all();

        LogService::log('Created', $department, [
            'name' => $department->name,
            'floors' => $floorNames,
            'floors_count' => count($floorNames),
        ], 'medium');

        $department->load(['floors.block.buildings:id,name', 'creator:id,name', 'updater:id,name']);

        return response()->json([
            'status' => true,
            'message' => 'Department added successfully.',
            'data' => $this->formatDepartment($department),
        ]);
    }

    public function update(Request $request, int $id)
    {
        $department = Department::with(['floors.block.buildings:id,name'])->findOrFail($id);

        $validated = $request->validate([
            'name' => [
                'required',
                Rule::unique('departments', 'name')->ignore($id)->whereNull('deleted_at'),
            ],
            'floor_ids' => ['required', 'array', 'min:1'],
            'floor_ids.*' => [
                'integer',
                Rule::exists('floors', 'id')->where(function ($query) {
                    $query->whereNull('deleted_at');
                }),
            ],
        ]);

        $oldName = $department->name;
        $oldFloors = $department->floors->pluck('name')->sort()->values()->all();
        $actorId = optional($request->user())->id ?? optional(auth()->user())->id;
        $floorIds = collect($validated['floor_ids'])->map(fn($floorId) => (int) $floorId)->values()->all();

        $department->update([
            'name' => $validated['name'],
            'updated_by' => $actorId,
        ]);
        $department->floors()->sync($floorIds);

        $newFloors = Floor::query()
            ->whereIn('id', $floorIds)
            ->orderBy('name')
            ->pluck('name')
            ->values()
            ->all();

        $changes = [];
        if ($oldName !== $validated['name']) {
            $changes['name'] = ['from' => $oldName, 'to' => $validated['name']];
        }

        $addedFloors = array_values(array_diff($newFloors, $oldFloors));
        $removedFloors = array_values(array_diff($oldFloors, $newFloors));

        if (!empty($addedFloors)) {
            $changes['floors_added'] = $addedFloors;
        }
        if (!empty($removedFloors)) {
            $changes['floors_removed'] = $removedFloors;
        }

        if (!empty($changes)) {
            LogService::log('Updated', $department, $changes, 'high');
        }

        $department->load(['floors.block.buildings:id,name', 'creator:id,name', 'updater:id,name']);

        return response()->json([
            'status' => true,
            'message' => 'Department updated successfully.',
            'data' => $this->formatDepartment($department),
        ]);
    }

    public function destroy(int $id)
    {
        $department = Department::findOrFail($id);

        LogService::log('Deleted', $department, ['name' => $department->name], 'critical');
        $department->delete();

        return response()->json([
            'status' => true,
            'message' => 'Department deleted successfully.',
        ]);
    }

    public function logs(Request $request, int $id)
    {
        $perPage = min(max((int) $request->integer('per_page', 20), 1), 100);
        Department::withTrashed()->findOrFail($id);

        $logs = Activity::query()
            ->where('subject_type', Department::class)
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

    private function formatDepartment(Department $department): array
    {
        $floors = $department->floors
            ->map(function (Floor $floor) {
                return [
                    'id' => $floor->id,
                    'name' => $floor->name,
                    'block' => $floor->block
                        ? [
                            'id' => $floor->block->id,
                            'name' => $floor->block->name,
                            'buildings' => $floor->block->buildings
                                ->map(function (Building $building) {
                                    return [
                                        'id' => $building->id,
                                        'name' => $building->name,
                                    ];
                                })
                                ->values(),
                        ]
                        : null,
                ];
            })
            ->values();

        return [
            'id' => $department->id,
            'name' => $department->name,
            'floors' => $floors,
            'floors_count' => $floors->count(),
            'created_by_name' => optional($department->creator)->name ?? '-',
            'updated_by_name' => optional($department->updater)->name ?? '-',
            'created_at' => optional($department->created_at)->toISOString(),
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

        $addedFloors = $properties['floors_added'] ?? null;
        $removedFloors = $properties['floors_removed'] ?? null;

        if (is_array($addedFloors) && !empty($addedFloors)) {
            $messageParts[] = 'Floors added: ' . implode(', ', $addedFloors);
        }
        if (is_array($removedFloors) && !empty($removedFloors)) {
            $messageParts[] = 'Floors removed: ' . implode(', ', $removedFloors);
        }

        if (isset($properties['floors']) && is_array($properties['floors'])) {
            $messageParts[] = 'Floors: ' . implode(', ', $properties['floors']);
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
