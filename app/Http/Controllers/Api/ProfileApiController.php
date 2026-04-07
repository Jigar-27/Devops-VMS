<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class ProfileApiController extends Controller
{
    public function show(Request $request)
    {
        $user = User::with('visitorProfile')->find($request->user()->id);

        return response()->json([
            'status' => true,
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'mobile' => $user->mobile,
                'profile' => $user->visitorProfile ? [
                    'address' => $user->visitorProfile->address,
                    'pincode' => $user->visitorProfile->pincode,
                    'gender' => $user->visitorProfile->gender,
                    'age' => $user->visitorProfile->age,
                ] : null,
            ],
        ]);
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'mobile' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:255'],
            'pincode' => ['nullable', 'string', 'max:6'],
            'gender' => ['nullable', 'string', 'max:20'],
            'age' => ['nullable', 'integer', 'min:1', 'max:120'],
        ]);

        $user = User::with('visitorProfile')->find($request->user()->id);

        $user->name = $validated['name'];
        $user->mobile = $validated['mobile'] ?? $user->mobile;
        $user->save();

        $user->visitorProfile()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'address' => $validated['address'] ?? null,
                'pincode' => $validated['pincode'] ?? null,
                'gender' => $validated['gender'] ?? null,
                'age' => $validated['age'] ?? null,
            ]
        );

        return $this->show($request);
    }
}
