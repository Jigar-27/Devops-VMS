<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Block;
use App\Models\Building;
use App\Services\LogService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Spatie\Activitylog\Models\Activity;

class BlockApiController extends Controller
{
    public function index(Request $request)
    {
        $perPage = min(max((int) $request->integer('per_page', 10), 1), 100);
        $search = trim((string) $request->query('search', ''));

        $query = Block::query()
            ->with([
                'buildings:id,name',
                'creator:id,name',
                'updater:id,name',
            ])
            ->latest('id');

        if ($search !== '') {
            $query->where(function ($blockQuery) use ($search) {
                $blockQuery
                    ->where('name', 'like', '%' . $search . '%')
                    ->orWhereHas('buildings', function ($buildingQuery) use ($search) {
                        $buildingQuery->where('name', 'like', '%' . $search . '%');
                    })
                    ->orWhereHas('creator', function ($creatorQuery) use ($search) {
                        $creatorQuery->where('name', 'like', '%' . $search . '%');
                    })
                    ->orWhereHas('updater', function ($updaterQuery) use ($search) {
                        $updaterQuery->where('name', 'like', '%' . $search . '%');
                    });
            });
        }

        $blocks = $query->paginate($perPage);

        return response()->json([
            'status' => true,
            'data' => $blocks->getCollection()->map(fn(Block $block) => $this->formatBlock($block))->values(),
            'meta' => [
                'current_page' => $blocks->currentPage(),
                'last_page' => $blocks->lastPage(),
                'per_page' => $blocks->perPage(),
                'total' => $blocks->total(),
            ],
        ]);
    }

    public function createData()
    {
        $buildings = Building::query()
            ->whereNull('deleted_at')
            ->orderBy('name')
            ->get(['id', 'name']);

        return response()->json([
            'status' => true,
            'data' => [
                'buildings' => $buildings->map(function (Building $building) {
                    return [
                        'id' => $building->id,
                        'name' => $building->name,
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
                Rule::unique('blocks', 'name')->whereNull('deleted_at'),
            ],
            'building_ids' => ['required', 'array', 'min:1'],
            'building_ids.*' => [
                'integer',
                Rule::exists('buildings', 'id')->where(function ($query) {
                    $query->whereNull('deleted_at');
                }),
            ],
        ]);

        $actorId = optional($request->user())->id ?? optional(auth()->user())->id;

        $block = Block::create([
            'name' => $validated['name'],
            'created_by' => $actorId,
            'updated_by' => $actorId,
        ]);

        $buildingIds = collect($validated['building_ids'])->map(fn($id) => (int) $id)->values()->all();
        $block->buildings()->sync($buildingIds);

        $buildingNames = Building::query()
            ->whereIn('id', $buildingIds)
            ->orderBy('name')
            ->pluck('name')
            ->values()
            ->all();

        LogService::log('Created', $block, [
            'name' => $block->name,
            'buildings' => $buildingNames,
            'buildings_count' => count($buildingNames),
        ], 'medium');

        $block->load(['buildings:id,name', 'creator:id,name', 'updater:id,name']);

        return response()->json([
            'status' => true,
            'message' => 'Block added successfully.',
            'data' => $this->formatBlock($block),
        ]);
    }

    public function update(Request $request, int $id)
    {
        $block = Block::with('buildings:id,name')->findOrFail($id);

        $validated = $request->validate([
            'name' => [
                'required',
                Rule::unique('blocks', 'name')->ignore($id)->whereNull('deleted_at'),
            ],
            'building_ids' => ['required', 'array', 'min:1'],
            'building_ids.*' => [
                'integer',
                Rule::exists('buildings', 'id')->where(function ($query) {
                    $query->whereNull('deleted_at');
                }),
            ],
        ]);

        $oldName = $block->name;
        $oldBuildings = $block->buildings->pluck('name')->sort()->values()->all();
        $actorId = optional($request->user())->id ?? optional(auth()->user())->id;

        $buildingIds = collect($validated['building_ids'])->map(fn($buildingId) => (int) $buildingId)->values()->all();

        $block->update([
            'name' => $validated['name'],
            'updated_by' => $actorId,
        ]);
        $block->buildings()->sync($buildingIds);

        $newBuildings = Building::query()
            ->whereIn('id', $buildingIds)
            ->orderBy('name')
            ->pluck('name')
            ->values()
            ->all();

        $changes = [];
        if ($oldName !== $validated['name']) {
            $changes['name'] = ['from' => $oldName, 'to' => $validated['name']];
        }

        $addedBuildings = array_values(array_diff($newBuildings, $oldBuildings));
        $removedBuildings = array_values(array_diff($oldBuildings, $newBuildings));

        if (!empty($addedBuildings)) {
            $changes['buildings_added'] = $addedBuildings;
        }

        if (!empty($removedBuildings)) {
            $changes['buildings_removed'] = $removedBuildings;
        }

        if (!empty($changes)) {
            LogService::log('Updated', $block, $changes, 'high');
        }

        $block->load(['buildings:id,name', 'creator:id,name', 'updater:id,name']);

        return response()->json([
            'status' => true,
            'message' => 'Block updated successfully.',
            'data' => $this->formatBlock($block),
        ]);
    }

    public function destroy(int $id)
    {
        $block = Block::findOrFail($id);

        LogService::log('Deleted', $block, ['name' => $block->name], 'critical');
        $block->delete();

        return response()->json([
            'status' => true,
            'message' => 'Block deleted successfully.',
        ]);
    }

    public function logs(Request $request, int $id)
    {
        $perPage = min(max((int) $request->integer('per_page', 20), 1), 100);
        Block::withTrashed()->findOrFail($id);

        $logs = Activity::query()
            ->where('subject_type', Block::class)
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

    private function formatBlock(Block $block): array
    {
        $buildings = $block->buildings
            ->map(function (Building $building) {
                return [
                    'id' => $building->id,
                    'name' => $building->name,
                ];
            })
            ->values();

        return [
            'id' => $block->id,
            'name' => $block->name,
            'buildings' => $buildings,
            'buildings_count' => $buildings->count(),
            'created_by_name' => optional($block->creator)->name ?? '-',
            'updated_by_name' => optional($block->updater)->name ?? '-',
            'created_at' => optional($block->created_at)->toISOString(),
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
