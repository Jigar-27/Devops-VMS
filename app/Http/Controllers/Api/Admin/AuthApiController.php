<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthApiController extends Controller
{
    public function login(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::query()
            ->where('email', $validated['email'])
            ->first();

        if (!$user || !Hash::check((string) $validated['password'], (string) $user->password)) {
            return response()->json([
                'status' => false,
                'message' => 'Invalid credentials.',
                'errors' => [
                    'email' => ['Invalid credentials.'],
                ],
            ], 422);
        }

        $user->loadMissing(['role', 'roles', 'visitorProfile']);
        $roleName = (string) ($user->role?->name ?: ($user->getRoleNames()->first() ?? 'User'));
        $permissions = $user->getAllPermissions()
            ->pluck('name')
            ->map(fn($permissionName) => (string) $permissionName)
            ->values()
            ->all();

        if (strtoupper($roleName) === 'VISITOR') {
            return response()->json([
                'status' => false,
                'message' => 'Unauthorized for admin app.',
            ], 403);
        }

        $user->tokens()->delete();
        $token = $user->createToken('admin-mobile-app')->plainTextToken;

        return response()->json([
            'status' => true,
            'message' => 'Login successful.',
            'data' => [
                'token' => $token,
                'user' => [
                    'id' => $user->id,
                    'name' => (string) $user->name,
                    'email' => $user->email,
                    'role_name' => $roleName,
                    'permissions' => $permissions,
                    'avatar_initial' => mb_strtoupper(mb_substr(trim((string) $user->name), 0, 1)) ?: 'U',
                    'notification_count' => $user->hasRole('ASSISTANT')
                        ? $user->unreadNotifications()->count()
                        : 0,
                ],
            ],
        ]);
    }

    public function logout(Request $request)
    {
        $token = $request->user()?->currentAccessToken();
        if ($token) {
            $token->delete();
        }

        return response()->json([
            'status' => true,
            'message' => 'Logged out successfully.',
        ]);
    }
}
