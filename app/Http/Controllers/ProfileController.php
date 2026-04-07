<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use App\Services\LogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class ProfileController extends Controller
{
    public function edit()
    {
        $user = auth()->user() ?? auth('visitor')->user();

        if (!$user) {
            return redirect()->route('login');
        }

        $isVisitor = false;

        if ($user->visitorProfile) {
            $isVisitor = true;
        } elseif ($user->role && $user->role->name === 'VISITOR') {
            $isVisitor = true;
        }

        return view('profile.edit', compact('user', 'isVisitor'));
    }

    public function update(Request $request)
    {
        $user = auth()->user() ?? auth('visitor')->user();

        if (!$user) {
            return redirect()->route('login');
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|max:255',
            'mobile' => 'nullable|string|max:15',
            'password' => 'nullable|min:6|confirmed',
        ]);

        $changes = [];

        /* ---------------- PASSWORD ---------------- */
        if ($request->filled('password')) {

            if (!$request->filled('current_password')) {
                return back()->withErrors([
                    'current_password' => 'Please enter your current password.'
                ]);
            }

            if (!Hash::check($request->current_password, $user->password)) {
                return back()->withErrors([
                    'current_password' => 'Current password is incorrect.'
                ]);
            }

            $user->password = Hash::make($request->password);
            $changes['password'] = 'changed';
        }

        /* ---------------- USER DATA ---------------- */
        $oldUser = $user->only(['name', 'email', 'mobile']);

        $user->name = $request->name;
        $user->email = $request->email;
        $user->mobile = $request->mobile;
        $user->save();

        foreach ($oldUser as $key => $oldValue) {
            if ($oldValue != $user->$key) {
                $changes[$key] = [
                    'from' => $oldValue,
                    'to' => $user->$key,
                ];
            }
        }

        /* ---------------- VISITOR PROFILE ---------------- */
        $isVisitor = $user->visitorProfile ||
            ($user->role && $user->role->name === 'VISITOR');

        if ($isVisitor) {

            $oldVisitor = $user->visitorProfile
                ? $user->visitorProfile->only(['address', 'pincode', 'age', 'gender'])
                : [];

            $user->visitorProfile()->updateOrCreate(
                ['user_id' => $user->id], // ✅ CORRECT KEY
                [
                    'address' => $request->address,
                    'pincode' => $request->pincode,
                    'age' => $request->age,
                    'gender' => $request->gender,
                ]
            );

            foreach (['address', 'pincode', 'age', 'gender'] as $field) {
                $oldVal = $oldVisitor[$field] ?? null;
                $newVal = $request->$field;

                if ($oldVal != $newVal) {
                    $changes['visitor_' . $field] = [
                        'from' => $oldVal,
                        'to' => $newVal,
                    ];
                }
            }
        }

        /* ---------------- LOG ---------------- */
        if (!empty($changes)) {
            LogService::log('Updated Profile', $user, $changes, 'high');
        }

        return redirect()
            ->route('profile.edit')
            ->with('success', 'Profile updated successfully.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
