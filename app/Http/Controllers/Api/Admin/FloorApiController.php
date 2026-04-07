<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Block;
use App\Models\Building;
use App\Models\Floor;
use App\Services\LogService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Spatie\Activitylog\Models\Activity;

class FloorApiController extends Controller
{
    public function index(Request $request)
    {
        $perPage = min(max((int) $request->integer('per_page', 10), 1), 100);
        $search = trim((string) $request->query('search', ''));

        $query = Floor::query()
            ->with([
                'block' => function ($blockQuery) {
                    $blockQuery->with(['buildings:id,name']);
                },
                'creator:id,name',
                'updater:id,name',
            ])
            ->latest('id');

        if ($search !== '') {
            $query->where(function ($floorQuery) use ($search) {
                $floorQuery
                    ->where('name', 'like', '%' . $search . '%')
                    ->orWhereHas('block', function ($blockQuery) use ($search) {
                        $blockQuery
                            ->where('name', 'like', '%' . $search . '%')
                            ->orWhereHas('buildings', function ($buildingQuery) use ($search) {
                                $buildingQuery->where('name', 'like', '%' . $search . '%');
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

        $floors = $query->paginate($perPage);

        return response()->json([
            'status' => true,
            'data' => $floors->getCollection()->map(fn(Floor $floor) => $this->formatFloor($floor))->values(),
            'meta' => [
                'current_page' => $floors->currentPage(),
                'last_page' => $floors->lastPage(),
                'per_page' => $floors->perPage(),
                'total' => $floors->total(),
            ],
        ]);
    }

    public function createData()
    {
        $blocks = Block::query()
            ->whereNull('deleted_at')
            ->with(['buildings:id,name'])
            ->orderBy('name')
            ->get(['id', 'name']);

        return response()->json([
            'status' => true,
            'data' => [
                'blocks' => $blocks->map(function (Block $block) {
                    return [
                        'id' => $block->id,
                        'name' => $block->name,
                        'buildings' => $block->buildings
                            ->map(function (Building $building) {
                                return [
                                    'id' => $building->id,
                                    'name' => $building->name,
                                ];
                            })
                            ->values(),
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
                Rule::unique('floors', 'name')
                    ->where(function ($query) use ($request) {
                        $query
                            ->where('block_id', (int) $request->input('block_id'))
                            ->whereNull('deleted_at');
                    }),
            ],
            'block_id' => [
                'required',
                'integer',
                Rule::exists('blocks', 'id')->where(function ($query) {
                    $query->whereNull('deleted_at');
                }),
            ],
        ]);

        $actorId = optional($request->user())->id ?? optional(auth()->user())->id;

        $floor = Floor::create([
            'name' => $validated['name'],
            'block_id' => (int) $validated['block_id'],
            'created_by' => $actorId,
            'updated_by' => $actorId,
        ]);

        $floor->load(['block.buildings:id,name', 'creator:id,name', 'updater:id,name']);

        LogService::log('Created', $floor, [
            'name' => $floor->name,
            'block' => optional($floor->block)->name,
            'buildings' => optional($floor->block)->buildings?->pluck('name')->values()->all() ?? [],
        ], 'medium');

        return response()->json([
            'status' => true,
            'message' => 'Floor added successfully.',
            'data' => $this->formatFloor($floor),
        ]);
    }

    public function update(Request $request, int $id)
    {
        $floor = Floor::with(['block.buildings:id,name'])->findOrFail($id);

        $validated = $request->validate([
            'name' => [
                'required',
                Rule::unique('floors', 'name')
                    ->where(function ($query) use ($request) {
                        $query
                            ->where('block_id', (int) $request->input('block_id'))
                            ->whereNull('deleted_at');
                    })
                    ->ignore($id),
            ],
            'block_id' => [
                'required',
                'integer',
                Rule::exists('blocks', 'id')->where(function ($query) {
                    $query->whereNull('deleted_at');
                }),
            ],
        ]);

        $oldName = $floor->name;
        $oldBlockName = optional($floor->block)->name ?? '-';
        $oldBuildingNames = optional($floor->block)->buildings?->pluck('name')->sort()->values()->all() ?? [];

        $actorId = optional($request->user())->id ?? optional(auth()->user())->id;

        $floor->update([
            'name' => $validated['name'],
            'block_id' => (int) $validated['block_id'],
            'updated_by' => $actorId,
        ]);

        $floor->load(['block.buildings:id,name', 'creator:id,name', 'updater:id,name']);

        $newBlockName = optional($floor->block)->name ?? '-';
        $newBuildingNames = optional($floor->block)->buildings?->pluck('name')->sort()->values()->all() ?? [];

        $changes = [];
        if ($oldName !== $validated['name']) {
            $changes['name'] = ['from' => $oldName, 'to' => $validated['name']];
        }

        if ($oldBlockName !== $newBlockName) {
            $changes['block'] = ['from' => $oldBlockName, 'to' => $newBlockName];
        }

        $addedBuildings = array_values(array_diff($newBuildingNames, $oldBuildingNames));
        $removedBuildings = array_values(array_diff($oldBuildingNames, $newBuildingNames));

        if (!empty($addedBuildings)) {
            $changes['buildings_added'] = $addedBuildings;
        }
        if (!empty($removedBuildings)) {
            $changes['buildings_removed'] = $removedBuildings;
        }

        if (!empty($changes)) {
            LogService::log('Updated', $floor, $changes, 'high');
        }

        return response()->json([
            'status' => true,
            'message' => 'Floor updated successfully.',
            'data' => $this->formatFloor($floor),
        ]);
    }

    public function destroy(int $id)
    {
        $floor = Floor::findOrFail($id);

        LogService::log('Deleted', $floor, ['name' => $floor->name], 'critical');
        $floor->delete();

        return response()->json([
            'status' => true,
            'message' => 'Floor deleted successfully.',
        ]);
    }

    public function logs(Request $request, int $id)
    {
        $perPage = min(max((int) $request->integer('per_page', 20), 1), 100);
        Floor::withTrashed()->findOrFail($id);

        $logs = Activity::query()
            ->where('subject_type', Floor::class)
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

    private function formatFloor(Floor $floor): array
    {
        $block = $floor->block;
        $buildings = $block
            ? $block->buildings
                ->map(function (Building $building) {
                    return [
                        'id' => $building->id,
                        'name' => $building->name,
                    ];
                })
                ->values()
            : collect();

        return [
            'id' => $floor->id,
            'name' => $floor->name,
            'block' => $block
                ? [
                    'id' => $block->id,
                    'name' => $block->name,
                    'buildings' => $buildings,
                ]
                : null,
            'created_by_name' => optional($floor->creator)->name ?? '-',
            'updated_by_name' => optional($floor->updater)->name ?? '-',
            'created_at' => optional($floor->created_at)->toISOString(),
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

        if (isset($properties['block']['from'], $properties['block']['to'])) {
            $messageParts[] = sprintf(
                "Block changed from '%s' to '%s'",
                $properties['block']['from'],
                $properties['block']['to']
            );
        } elseif (isset($properties['block']) && is_string($properties['block'])) {
            $messageParts[] = 'Block: ' . $properties['block'];
        }

        $addedBuildings = $properties['buildings_added'] ?? null;
        $removedBuildings = $properties['buildings_removed'] ?? null;

        if (is_array($addedBuildings) && !empty($addedBuildings)) {
            $messageParts[] = 'Buildings added: ' . implode(', ', $addedBuildings);
        }
        if (is_array($removedBuildings) && !empty($removedBuildings)) {
            $messageParts[] = 'Buildings removed: ' . implode(', ', $removedBuildings);
        }

        if (isset($properties['buildings']) && is_array($properties['buildings'])) {
            $messageParts[] = 'Buildings: ' . implode(', ', $properties['buildings']);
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
