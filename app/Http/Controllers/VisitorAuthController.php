<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use App\Models\Role;

class VisitorAuthController extends Controller
{
    public function showLoginForm()
    {
        return view('visitor.login');
    }

    // STEP 1: Validate credentials + Generate OTP
    public function login(Request $request)
    {
        // 1. Validate Mobile
        $request->validate([
            'mobile' => 'required|digits:10',
        ]);

        $user = User::where('mobile', $request->mobile)->first();
        $visitorRoleId = Role::where('name', 'VISITOR')->value('id');

        // 2. Check User & Role
        if (!$user || $user->role_id != $visitorRoleId) {
            return back()->withErrors(['mobile' => 'Mobile number not found or unauthorized.']);
        }

        // 3. Generate OTP
        $otp = rand(100000, 999999);
        $user->otp_token = $otp;
        $user->save();

        // 4. Store ID in session
        session(['otp_user_id' => $user->id]);

        // 5. REDIRECT BACK with 'otp_sent' flag
        return back()
        ->with('otp_sent', true)
        ->with('mobile', $request->mobile) // <--- ADD THIS so the input stays filled
        ->with('message', "OTP generated: $otp");
    }
    // STEP 2: Show OTP Form
    public function showOtpForm()
    {
        if (!session()->has('otp_user_id')) {
            return redirect()->route('visitor.login');
        }

        return view('visitor.otp');
    }

    // STEP 3: Verify OTP
    public function verifyOtp(Request $request)
    {
        $request->validate([
            'otp' => 'required|numeric'
        ]);

        $user = User::find(session('otp_user_id'));

        if (!$user || $user->otp_token != $request->otp) {
            return back()->withErrors(['otp' => 'Invalid OTP']);
        }

        // Clear OTP
        $user->otp_token = null;
        $user->save();

        // Now log user in
        Auth::guard('visitor')->login($user);

        session()->forget('otp_user_id');
        $request->session()->regenerate();

        return redirect()->route('visits.history')
            ->with('success', 'Login successful');
    }

    public function logout(Request $request)
    {
        Auth::guard('visitor')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('visitor.login');
    }
}
