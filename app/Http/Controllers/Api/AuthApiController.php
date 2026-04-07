<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;

class AuthApiController extends Controller
{
    public function requestOtp(Request $request)
    {
        $validated = $request->validate([
            'mobile' => ['required', 'digits:10'],
        ]);

        $user = User::where('mobile', $validated['mobile'])->first();
        $visitorRoleId = Role::where('name', 'VISITOR')->value('id');

        if (
            !$user ||
            ($visitorRoleId && (int) $user->role_id !== (int) $visitorRoleId)
        ) {
            return response()->json([
                'status' => false,
                'message' => 'Mobile number not found or unauthorized.',
            ], 422);
        }

        $otp = (string) random_int(100000, 999999);
        $user->otp_token = $otp;
        $user->save();

        return response()->json([
            'status' => true,
            'message' => 'OTP sent successfully.',
            'data' => app()->isLocal() ? ['otp' => $otp] : null,
        ]);
    }

    public function verifyOtp(Request $request)
    {
        $validated = $request->validate([
            'mobile' => ['required', 'digits:10'],
            'otp' => ['required', 'digits:6'],
        ]);

        $user = User::where('mobile', $validated['mobile'])->first();

        if (!$user || (string) $user->otp_token !== (string) $validated['otp']) {
            return response()->json([
                'status' => false,
                'message' => 'Invalid OTP',
            ], 422);
        }

        $user->otp_token = null;
        $user->save();

        $token = $user->createToken('mobile-app')->plainTextToken;

        return response()->json([
            'status' => true,
            'data' => [
                'token' => $token,
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'mobile' => $user->mobile,
                ],
            ],
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()?->currentAccessToken()?->delete();

        return response()->json([
            'status' => true,
            'message' => 'Logged out successfully',
        ]);
    }
}
