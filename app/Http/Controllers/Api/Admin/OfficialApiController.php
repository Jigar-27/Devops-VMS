<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Building;
use App\Models\Department;
use App\Models\Official;
use App\Models\User;
use App\Services\LogService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Spatie\Activitylog\Models\Activity;

class OfficialApiController extends Controller
{
    public function index(Request $request)
    {
        $perPage = min(max((int) $request->integer('per_page', 10), 1), 100);
        $search = trim((string) $request->query('search', ''));

        $query = Official::query()
            ->with([
                'assistant:id,name',
                'department' => function ($departmentQuery) {
                    $departmentQuery->with(['floors' => function ($floorQuery) {
                        $floorQuery->with(['block' => function ($blockQuery) {
                            $blockQuery->with(['buildings:id,name']);
                        }]);
                    }]);
                },
                'creator:id,name',
                'updater:id,name',
            ])
            ->latest('id');

        if ($search !== '') {
            $query->where(function ($officialQuery) use ($search) {
                $officialQuery
                    ->where('name', 'like', '%' . $search . '%')
                    ->orWhere('email', 'like', '%' . $search . '%')
                    ->orWhere('designation', 'like', '%' . $search . '%')
                    ->orWhere('mobile_no', 'like', '%' . $search . '%')
                    ->orWhereHas('assistant', function ($assistantQuery) use ($search) {
                        $assistantQuery->where('name', 'like', '%' . $search . '%');
                    })
                    ->orWhereHas('department', function ($departmentQuery) use ($search) {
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

        $officials = $query->paginate($perPage);

        return response()->json([
            'status' => true,
            'data' => $officials->getCollection()->map(fn(Official $official) => $this->formatOfficial($official))->values(),
            'meta' => [
                'current_page' => $officials->currentPage(),
                'last_page' => $officials->lastPage(),
                'per_page' => $officials->perPage(),
                'total' => $officials->total(),
            ],
        ]);
    }

    public function createData()
    {
        $departments = Department::query()
            ->whereNull('deleted_at')
            ->with(['floors' => function ($floorQuery) {
                $floorQuery->with(['block' => function ($blockQuery) {
                    $blockQuery->with(['buildings:id,name']);
                }]);
            }])
            ->orderBy('name')
            ->get(['id', 'name']);

        $assistants = User::query()
            ->whereHas('role', function ($roleQuery) {
                $roleQuery->whereRaw('UPPER(name) = ?', ['ASSISTANT']);
            })
            ->orderBy('name')
            ->get(['id', 'name']);

        return response()->json([
            'status' => true,
            'data' => [
                'departments' => $departments->map(function (Department $department) {
                    return [
                        'id' => $department->id,
                        'name' => $department->name,
                        'floors' => $department->floors->map(function ($floor) {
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
                    ];
                })->values(),
                'assistants' => $assistants->map(function (User $assistant) {
                    return [
                        'id' => $assistant->id,
                        'name' => $assistant->name,
                    ];
                })->values(),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'designation' => ['required', 'string', 'max:255'],
            'department_id' => [
                'required',
                'integer',
                Rule::exists('departments', 'id')->where(function ($query) {
                    $query->whereNull('deleted_at');
                }),
            ],
            'email' => [
                'required',
                'email',
                Rule::unique('officials', 'email')->whereNull('deleted_at'),
            ],
            'mobile_no' => [
                'required',
                'digits:10',
                Rule::unique('officials', 'mobile_no')->whereNull('deleted_at'),
            ],
            'assistant_user_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where(function ($query) {
                    $query->whereNull('deleted_at');
                }),
            ],
        ]);

        $actorId = optional($request->user())->id ?? optional(auth()->user())->id;

        $official = Official::create([
            'name' => $validated['name'],
            'designation' => $validated['designation'],
            'department_id' => (int) $validated['department_id'],
            'email' => $validated['email'],
            'mobile_no' => $validated['mobile_no'],
            'assistant_user_id' => isset($validated['assistant_user_id'])
                ? (int) $validated['assistant_user_id']
                : null,
            'created_by' => $actorId,
            'updated_by' => $actorId,
        ]);

        $official->load(['assistant:id,name', 'department.floors.block.buildings:id,name', 'creator:id,name', 'updater:id,name']);

        LogService::log('Created', $official, [
            'name' => $official->name,
            'designation' => $official->designation,
            'department' => optional($official->department)->name ?? '-',
            'assistant' => optional($official->assistant)->name ?? '-',
        ], 'medium');

        return response()->json([
            'status' => true,
            'message' => 'Official added successfully.',
            'data' => $this->formatOfficial($official),
        ]);
    }

    public function update(Request $request, int $id)
    {
        $official = Official::with(['assistant:id,name', 'department.floors.block.buildings:id,name'])->findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'designation' => ['required', 'string', 'max:255'],
            'department_id' => [
                'required',
                'integer',
                Rule::exists('departments', 'id')->where(function ($query) {
                    $query->whereNull('deleted_at');
                }),
            ],
            'email' => [
                'required',
                'email',
                Rule::unique('officials', 'email')->ignore($id)->whereNull('deleted_at'),
            ],
            'mobile_no' => [
                'required',
                'digits:10',
                Rule::unique('officials', 'mobile_no')->ignore($id)->whereNull('deleted_at'),
            ],
            'assistant_user_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where(function ($query) {
                    $query->whereNull('deleted_at');
                }),
            ],
        ]);

        $oldName = $official->name;
        $oldEmail = $official->email;
        $oldDesignation = $official->designation;
        $oldMobile = $official->mobile_no;
        $oldDepartmentName = optional($official->department)->name ?? '-';
        $oldAssistantName = optional($official->assistant)->name ?? '-';
        $actorId = optional($request->user())->id ?? optional(auth()->user())->id;

        $official->update([
            'name' => $validated['name'],
            'designation' => $validated['designation'],
            'department_id' => (int) $validated['department_id'],
            'email' => $validated['email'],
            'mobile_no' => $validated['mobile_no'],
            'assistant_user_id' => isset($validated['assistant_user_id'])
                ? (int) $validated['assistant_user_id']
                : null,
            'updated_by' => $actorId,
        ]);

        $official->load(['assistant:id,name', 'department.floors.block.buildings:id,name', 'creator:id,name', 'updater:id,name']);

        $newDepartmentName = optional($official->department)->name ?? '-';
        $newAssistantName = optional($official->assistant)->name ?? '-';

        $changes = [];
        if ($oldName !== $validated['name']) {
            $changes['name'] = ['from' => $oldName, 'to' => $validated['name']];
        }
        if ($oldEmail !== $validated['email']) {
            $changes['email'] = ['from' => $oldEmail, 'to' => $validated['email']];
        }
        if ($oldDesignation !== $validated['designation']) {
            $changes['designation'] = ['from' => $oldDesignation, 'to' => $validated['designation']];
        }
        if ($oldMobile !== $validated['mobile_no']) {
            $changes['mobile_no'] = ['from' => $oldMobile, 'to' => $validated['mobile_no']];
        }
        if ($oldDepartmentName !== $newDepartmentName) {
            $changes['department'] = ['from' => $oldDepartmentName, 'to' => $newDepartmentName];
        }
        if ($oldAssistantName !== $newAssistantName) {
            $changes['assistant'] = ['from' => $oldAssistantName, 'to' => $newAssistantName];
        }

        if (!empty($changes)) {
            LogService::log('Updated', $official, $changes, 'high');
        }

        return response()->json([
            'status' => true,
            'message' => 'Official updated successfully.',
            'data' => $this->formatOfficial($official),
        ]);
    }

    public function destroy(int $id)
    {
        $official = Official::findOrFail($id);

        LogService::log('Deleted', $official, ['name' => $official->name], 'critical');
        $official->delete();

        return response()->json([
            'status' => true,
            'message' => 'Official deleted successfully.',
        ]);
    }

    public function logs(Request $request, int $id)
    {
        $perPage = min(max((int) $request->integer('per_page', 20), 1), 100);
        Official::withTrashed()->findOrFail($id);

        $logs = Activity::query()
            ->where('subject_type', Official::class)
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

    private function formatOfficial(Official $official): array
    {
        $department = $official->department;
        $floors = $department
            ? $department->floors
                ->map(function ($floor) {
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
                ->values()
            : collect();

        return [
            'id' => $official->id,
            'name' => $official->name,
            'designation' => $official->designation,
            'email' => $official->email,
            'mobile_no' => $official->mobile_no,
            'department' => $department
                ? [
                    'id' => $department->id,
                    'name' => $department->name,
                    'floors' => $floors,
                ]
                : null,
            'assistant' => $official->assistant
                ? [
                    'id' => $official->assistant->id,
                    'name' => $official->assistant->name,
                ]
                : null,
            'created_by_name' => optional($official->creator)->name ?? '-',
            'updated_by_name' => optional($official->updater)->name ?? '-',
            'created_at' => optional($official->created_at)->toISOString(),
        ];
    }

    private function formatLogDetails(Activity $log): string
    {
        $properties = $log->properties ? $log->properties->toArray() : [];
        $messageParts = [];

        foreach (['name', 'designation', 'email', 'mobile_no', 'department', 'assistant'] as $key) {
            if (isset($properties[$key]['from'], $properties[$key]['to'])) {
                $label = Str::title(str_replace('_', ' ', $key));
                $messageParts[] = sprintf(
                    "%s changed from '%s' to '%s'",
                    $label,
                    $properties[$key]['from'],
                    $properties[$key]['to']
                );
            } elseif (isset($properties[$key]) && is_string($properties[$key])) {
                $label = Str::title(str_replace('_', ' ', $key));
                $messageParts[] = $label . ': ' . $properties[$key];
            } elseif (isset($properties['attributes'][$key]) && is_string($properties['attributes'][$key])) {
                $label = Str::title(str_replace('_', ' ', $key));
                $messageParts[] = $label . ': ' . $properties['attributes'][$key];
            }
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
