<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use App\Models\VisitorProfile;
use App\Services\LogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Spatie\Activitylog\Models\Activity;

class VisitorApiController extends Controller
{
    public function index(Request $request)
    {
        $visitorRoleId = $this->resolveVisitorRoleId();
        if (!$visitorRoleId) {
            return response()->json([
                'status' => true,
                'data' => [],
                'meta' => [
                    'current_page' => 1,
                    'last_page' => 1,
                    'per_page' => 10,
                    'total' => 0,
                ],
            ]);
        }

        $perPage = min(max((int) $request->integer('per_page', 10), 1), 100);
        $search = trim((string) $request->query('search', ''));

        $query = User::query()
            ->where('role_id', $visitorRoleId)
            ->with(['visitorProfile'])
            ->latest('id');

        if ($search !== '') {
            $query->where(function ($visitorQuery) use ($search) {
                $visitorQuery
                    ->where('name', 'like', '%' . $search . '%')
                    ->orWhere('email', 'like', '%' . $search . '%')
                    ->orWhere('mobile', 'like', '%' . $search . '%')
                    ->orWhereHas('visitorProfile', function ($profileQuery) use ($search) {
                        $profileQuery
                            ->where('address', 'like', '%' . $search . '%')
                            ->orWhere('pincode', 'like', '%' . $search . '%')
                            ->orWhere('gender', 'like', '%' . $search . '%')
                            ->orWhereRaw('CAST(age AS CHAR) like ?', ['%' . $search . '%']);
                    });
            });
        }

        $visitors = $query->paginate($perPage);

        return response()->json([
            'status' => true,
            'data' => $visitors->getCollection()->map(fn(User $visitor) => $this->formatVisitor($visitor))->values(),
            'meta' => [
                'current_page' => $visitors->currentPage(),
                'last_page' => $visitors->lastPage(),
                'per_page' => $visitors->perPage(),
                'total' => $visitors->total(),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $visitorRoleId = $this->resolveVisitorRoleId();
        if (!$visitorRoleId) {
            return response()->json([
                'status' => false,
                'message' => 'VISITOR role not found.',
            ], 422);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => [
                'nullable',
                'email',
                Rule::unique('users', 'email')->whereNull('deleted_at'),
            ],
            'mobile' => [
                'required',
                'digits:10',
                Rule::unique('users', 'mobile')->whereNull('deleted_at'),
            ],
            'password' => ['nullable', 'string', 'min:6'],
            'address' => ['required', 'string', 'max:255'],
            'pincode' => ['required', 'digits:6'],
            'age' => ['required', 'integer', 'min:1', 'max:120'],
            'gender' => ['required', Rule::in(['Male', 'Female', 'Other'])],
        ]);

        $visitor = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'] ?? null,
            'mobile' => $validated['mobile'],
            'password' => !empty($validated['password']) ? Hash::make($validated['password']) : null,
            'role_id' => $visitorRoleId,
        ]);

        $visitor->visitorProfile()->create([
            'address' => $validated['address'],
            'pincode' => $validated['pincode'],
            'age' => (int) $validated['age'],
            'gender' => $validated['gender'],
        ]);

        LogService::log('Created', $visitor, [
            'name' => $visitor->name,
            'email' => $visitor->email ?? '-',
            'mobile' => $visitor->mobile ?? '-',
            'visitor_address' => $validated['address'],
            'visitor_pincode' => $validated['pincode'],
            'visitor_age' => (int) $validated['age'],
            'visitor_gender' => $validated['gender'],
            'role' => 'VISITOR',
        ], 'medium');

        $visitor->load(['visitorProfile']);

        return response()->json([
            'status' => true,
            'message' => 'Visitor added successfully.',
            'data' => $this->formatVisitor($visitor),
        ]);
    }

    public function update(Request $request, int $id)
    {
        $visitorRoleId = $this->resolveVisitorRoleId();
        if (!$visitorRoleId) {
            return response()->json([
                'status' => false,
                'message' => 'VISITOR role not found.',
            ], 422);
        }

        $visitor = User::with(['visitorProfile'])
            ->where('role_id', $visitorRoleId)
            ->findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => [
                'nullable',
                'email',
                Rule::unique('users', 'email')
                    ->ignore($id)
                    ->whereNull('deleted_at'),
            ],
            'mobile' => [
                'required',
                'digits:10',
                Rule::unique('users', 'mobile')
                    ->ignore($id)
                    ->whereNull('deleted_at'),
            ],
            'password' => ['nullable', 'string', 'min:6'],
            'address' => ['required', 'string', 'max:255'],
            'pincode' => ['required', 'digits:6'],
            'age' => ['required', 'integer', 'min:1', 'max:120'],
            'gender' => ['required', Rule::in(['Male', 'Female', 'Other'])],
        ]);

        $oldProfile = $visitor->visitorProfile;
        $oldValues = [
            'name' => $visitor->name,
            'email' => $visitor->email,
            'mobile' => $visitor->mobile,
            'address' => $oldProfile?->address,
            'pincode' => $oldProfile?->pincode,
            'age' => $oldProfile?->age,
            'gender' => $oldProfile?->gender,
        ];

        $visitor->name = $validated['name'];
        $visitor->email = $validated['email'] ?? null;
        $visitor->mobile = $validated['mobile'];
        if (!empty($validated['password'])) {
            $visitor->password = Hash::make($validated['password']);
        }
        $visitor->save();

        $visitor->visitorProfile()->updateOrCreate(
            ['user_id' => $visitor->id],
            [
                'address' => $validated['address'],
                'pincode' => $validated['pincode'],
                'age' => (int) $validated['age'],
                'gender' => $validated['gender'],
            ]
        );

        $changes = [];
        if ($oldValues['name'] !== $validated['name']) {
            $changes['name'] = ['from' => $oldValues['name'], 'to' => $validated['name']];
        }
        if (($oldValues['email'] ?? null) !== ($validated['email'] ?? null)) {
            $changes['email'] = ['from' => $oldValues['email'] ?? '-', 'to' => $validated['email'] ?? '-'];
        }
        if (($oldValues['mobile'] ?? null) !== ($validated['mobile'] ?? null)) {
            $changes['mobile'] = ['from' => $oldValues['mobile'] ?? '-', 'to' => $validated['mobile'] ?? '-'];
        }
        if (($oldValues['address'] ?? null) !== ($validated['address'] ?? null)) {
            $changes['visitor_address'] = ['from' => $oldValues['address'] ?? '-', 'to' => $validated['address']];
        }
        if (($oldValues['pincode'] ?? null) !== ($validated['pincode'] ?? null)) {
            $changes['visitor_pincode'] = ['from' => $oldValues['pincode'] ?? '-', 'to' => $validated['pincode']];
        }
        if ((string) ($oldValues['age'] ?? '') !== (string) ((int) $validated['age'])) {
            $changes['visitor_age'] = ['from' => (string) ($oldValues['age'] ?? '-'), 'to' => (string) ((int) $validated['age'])];
        }
        if (($oldValues['gender'] ?? null) !== ($validated['gender'] ?? null)) {
            $changes['visitor_gender'] = ['from' => $oldValues['gender'] ?? '-', 'to' => $validated['gender']];
        }
        if (!empty($validated['password'])) {
            $changes['password'] = 'Changed';
        }

        if (!empty($changes)) {
            LogService::log('Updated', $visitor, $changes, 'high');
        }

        $visitor->load(['visitorProfile']);

        return response()->json([
            'status' => true,
            'message' => 'Visitor updated successfully.',
            'data' => $this->formatVisitor($visitor),
        ]);
    }

    public function destroy(int $id)
    {
        $visitorRoleId = $this->resolveVisitorRoleId();
        if (!$visitorRoleId) {
            return response()->json([
                'status' => false,
                'message' => 'VISITOR role not found.',
            ], 422);
        }

        $visitor = User::where('role_id', $visitorRoleId)->findOrFail($id);

        LogService::log('Deleted', $visitor, [
            'name' => $visitor->name,
            'email' => $visitor->email ?? '-',
            'mobile' => $visitor->mobile ?? '-',
            'role' => 'VISITOR',
        ], 'critical');

        $visitor->delete();

        return response()->json([
            'status' => true,
            'message' => 'Visitor deleted successfully.',
        ]);
    }

    public function logs(Request $request, int $id)
    {
        $visitorRoleId = $this->resolveVisitorRoleId();
        if (!$visitorRoleId) {
            return response()->json([
                'status' => false,
                'message' => 'VISITOR role not found.',
            ], 422);
        }

        $perPage = min(max((int) $request->integer('per_page', 20), 1), 100);
        User::withTrashed()->where('role_id', $visitorRoleId)->findOrFail($id);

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

    private function formatVisitor(User $visitor): array
    {
        $profile = $visitor->visitorProfile;

        return [
            'id' => $visitor->id,
            'name' => $visitor->name,
            'email' => $visitor->email,
            'mobile' => $visitor->mobile,
            'profile' => [
                'address' => $profile?->address,
                'pincode' => $profile?->pincode,
                'gender' => $profile?->gender,
                'age' => $profile?->age,
            ],
            'created_at' => optional($visitor->created_at)->toISOString(),
            'updated_at' => optional($visitor->updated_at)->toISOString(),
        ];
    }

    private function resolveVisitorRoleId(): ?int
    {
        return Role::query()
            ->whereRaw('UPPER(name) = ?', ['VISITOR'])
            ->value('id');
    }

    private function formatLogDetails(Activity $log): string
    {
        $properties = $log->properties ? $log->properties->toArray() : [];
        $messageParts = [];

        foreach (['name', 'email', 'mobile', 'visitor_address', 'visitor_pincode', 'visitor_gender', 'visitor_age', 'role'] as $key) {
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
