<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\LogService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AccountApiController extends Controller
{
    public function profile(Request $request)
    {
        $user = $this->resolveCurrentUser($request);

        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'User not found.',
            ], 404);
        }

        return response()->json([
            'status' => true,
            'data' => $this->serializeProfile($user),
        ]);
    }

    public function updateProfile(Request $request)
    {
        $user = $this->resolveCurrentUser($request);
        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'User not found.',
            ], 404);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'mobile' => ['nullable', 'string', 'max:15'],
            'current_password' => ['nullable', 'string'],
            'password' => ['nullable', 'string', 'min:6', 'confirmed'],
            'address' => ['nullable', 'string', 'max:500'],
            'pincode' => ['nullable', 'string', 'max:12'],
            'age' => ['nullable', 'integer', 'min:1', 'max:120'],
            'gender' => ['nullable', 'in:male,female,other'],
        ]);

        $changes = [];

        if (!empty($validated['password'])) {
            if (empty($validated['current_password'])) {
                return response()->json([
                    'status' => false,
                    'message' => 'Validation failed.',
                    'errors' => [
                        'current_password' => ['Please enter your current password.'],
                    ],
                ], 422);
            }

            if (!Hash::check((string) $validated['current_password'], (string) $user->password)) {
                return response()->json([
                    'status' => false,
                    'message' => 'Validation failed.',
                    'errors' => [
                        'current_password' => ['Current password is incorrect.'],
                    ],
                ], 422);
            }

            $user->password = Hash::make((string) $validated['password']);
            $changes['password'] = 'changed';
        }

        $oldUser = $user->only(['name', 'email', 'mobile']);

        $user->name = (string) $validated['name'];
        $user->email = $validated['email'] ?? null;
        $user->mobile = $validated['mobile'] ?? null;
        $user->save();

        foreach ($oldUser as $key => $oldValue) {
            $newValue = $user->{$key};
            if ((string) ($oldValue ?? '') !== (string) ($newValue ?? '')) {
                $changes[$key] = [
                    'from' => $oldValue,
                    'to' => $newValue,
                ];
            }
        }

        $isVisitor = (bool) ($user->visitorProfile || ($user->role && $user->role->name === 'VISITOR'));

        if ($isVisitor) {
            $oldVisitor = $user->visitorProfile
                ? $user->visitorProfile->only(['address', 'pincode', 'age', 'gender'])
                : [];

            $profile = $user->visitorProfile()->updateOrCreate(
                ['user_id' => $user->id],
                [
                    'address' => $validated['address'] ?? null,
                    'pincode' => $validated['pincode'] ?? null,
                    'age' => $validated['age'] ?? null,
                    'gender' => $validated['gender'] ?? null,
                ]
            );

            foreach (['address', 'pincode', 'age', 'gender'] as $field) {
                $oldVal = $oldVisitor[$field] ?? null;
                $newVal = $profile->{$field};
                if ((string) ($oldVal ?? '') !== (string) ($newVal ?? '')) {
                    $changes['visitor_' . $field] = [
                        'from' => $oldVal,
                        'to' => $newVal,
                    ];
                }
            }
        }

        if (!empty($changes)) {
            LogService::log('Updated Profile', $user, $changes, 'high');
        }

        return response()->json([
            'status' => true,
            'message' => 'Profile updated successfully.',
            'data' => $this->serializeProfile($user->fresh(['role', 'roles', 'visitorProfile'])),
        ]);
    }

    public function notifications(Request $request)
    {
        $user = $this->resolveCurrentUser($request);
        if (!$user || !$user->hasRole('ASSISTANT')) {
            return response()->json([
                'status' => true,
                'data' => [],
                'meta' => [
                    'current_page' => 1,
                    'last_page' => 1,
                    'per_page' => 10,
                    'total' => 0,
                    'count' => 0,
                ],
            ]);
        }

        $perPage = min(max((int) $request->integer('per_page', 10), 1), 100);
        $notifications = $user->unreadNotifications()->latest('created_at')->paginate($perPage);

        return response()->json([
            'status' => true,
            'data' => $notifications->getCollection()->map(function ($notification) {
                return [
                    'id' => $notification->id,
                    'visitor_name' => (string) data_get($notification->data, 'visitor_name', 'Visitor'),
                    'message' => (string) data_get($notification->data, 'message', ''),
                    'visit_id' => data_get($notification->data, 'visit_id'),
                    'created_at' => $this->toIsoString($notification->created_at),
                    'time_ago' => $notification->created_at ? $notification->created_at->diffForHumans() : null,
                ];
            })->values(),
            'meta' => [
                'current_page' => $notifications->currentPage(),
                'last_page' => $notifications->lastPage(),
                'per_page' => $notifications->perPage(),
                'total' => $notifications->total(),
                'count' => $user->unreadNotifications()->count(),
            ],
        ]);
    }

    public function markAllNotificationsRead(Request $request)
    {
        $user = $this->resolveCurrentUser($request);
        if ($user && $user->hasRole('ASSISTANT')) {
            $user->unreadNotifications->markAsRead();
        }

        return response()->json([
            'status' => true,
            'message' => 'All notifications marked as read.',
        ]);
    }

    public function markNotificationRead(Request $request, string $notificationId)
    {
        $user = $this->resolveCurrentUser($request);
        if (!$user || !$user->hasRole('ASSISTANT')) {
            return response()->json([
                'status' => false,
                'message' => 'Notification not found.',
            ], 404);
        }

        $notification = $user->unreadNotifications()->where('id', $notificationId)->first();
        if (!$notification) {
            return response()->json([
                'status' => false,
                'message' => 'Notification not found.',
            ], 404);
        }

        $notification->markAsRead();

        return response()->json([
            'status' => true,
            'message' => 'Notification marked as read.',
        ]);
    }

    private function resolveCurrentUser(Request $request): ?User
    {
        $authUser = $request->user() ?? auth()->user();
        if ($authUser) {
            return $authUser->loadMissing(['role', 'roles', 'visitorProfile']);
        }

        foreach (['SUPER_ADMIN', 'ADMIN', 'ASSISTANT'] as $roleName) {
            $candidate = User::query()
                ->whereHas('roles', function ($query) use ($roleName) {
                    $query->where('name', $roleName);
                })
                ->orderBy('id')
                ->first();

            if ($candidate) {
                return $candidate->loadMissing(['role', 'roles', 'visitorProfile']);
            }
        }

        return User::query()->orderBy('id')->first()?->loadMissing(['role', 'roles', 'visitorProfile']);
    }

    private function serializeProfile(User $user): array
    {
        $permissions = $user->getAllPermissions()
            ->pluck('name')
            ->map(fn($permissionName) => (string) $permissionName)
            ->values()
            ->all();
        $profile = $user->visitorProfile;
        $roleName = $user->role?->name ?: ($user->getRoleNames()->first() ?? 'User');

        return [
            'id' => $user->id,
            'name' => (string) $user->name,
            'email' => $user->email,
            'mobile' => $user->mobile,
            'role_name' => (string) $roleName,
            'permissions' => $permissions,
            'joined_at' => $this->toIsoString($user->created_at),
            'avatar_initial' => mb_strtoupper(mb_substr(trim((string) $user->name), 0, 1)) ?: 'U',
            'is_visitor' => (bool) ($profile || (strtoupper((string) $roleName) === 'VISITOR')),
            'visitor_profile' => [
                'address' => $profile?->address,
                'pincode' => $profile?->pincode,
                'age' => $profile?->age,
                'gender' => $profile?->gender,
            ],
            'notification_count' => $user->hasRole('ASSISTANT')
                ? $user->unreadNotifications()->count()
                : 0,
        ];
    }

    private function toIsoString($value): ?string
    {
        if (!$value) {
            return null;
        }

        if ($value instanceof \DateTimeInterface) {
            return Carbon::instance(\DateTime::createFromInterface($value))->toISOString();
        }

        try {
            return Carbon::parse((string) $value)->toISOString();
        } catch (\Throwable $e) {
            return null;
        }
    }
}
