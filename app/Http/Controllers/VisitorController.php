<?php

namespace App\Http\Controllers;

use App\Models\Visitor;
use App\Models\User;
use App\Models\VisitorProfile;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use App\Models\Role;
use Illuminate\Support\Facades\Hash;

class VisitorController extends Controller
{
    public function index()
    {
        return view('visitor.index');
    }

    public function list()
    {
        return view('visitor.list');
    }

    public function create()
    {
        $documents = \App\Models\Document::select('id', 'document_type')->get();
        return view('visitor.create',compact('documents'));
    }

    // Used by Admin/Staff to add a visitor
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'nullable|email|unique:users,email',
            'mobile' => 'required|digits:10|unique:users,mobile',
            'password' => 'nullable|string|confirmed|min:8',
            'address' => 'required|string|max:255',
            'pincode' => 'required|digits:6', // <--- Added Validation
            'age' => 'required|integer|min:1|max:120',
            'gender' => 'required|in:Male,Female,Other',
        ]);

        $response = DB::transaction(function () use ($request) {

            $visitorRoleId = Role::where('name', 'VISITOR')->value('id');

            $userData = [
                'name' => $request->name,
                'mobile' => $request->mobile,
                'role_id' => $visitorRoleId,
            ];

            if ($request->email) {
                $userData['email'] = $request->email;
            }

            if ($request->password) {
                $userData['password'] = bcrypt($request->password);
            }

            // Step 1: Create the user
            $user = User::create($userData);

            // Step 2: Create the visitor profile
            $user->visitorProfile()->create([
                'address' => $request->address,
                'pincode' => $request->pincode, // <--- Added Save Logic
                'age' => $request->age,
                'gender' => $request->gender,
            ]);

            return redirect()->route('visits.create', $user->id)
                ->with('success', 'Visitor registered successfully!');
        });

        return $response;
    }

    public function checkMobile($mobile)
    {
        $users = User::where('mobile', $mobile)->get();

        $data = $users->map(function ($user) {
            return [
                'id' => $user->id,
                'name' => $user->name,
                'id_type' => $user->visitorProfile?->id_type ?? 'N/A',
            ];
        });

        return response()->json($data);
    }

    // Used for DataTables
    public function data()
    {
        $visitorRoleId = Role::where('name', 'VISITOR')->value('id');

        $users = User::with('visitorProfile')
            ->where('role_id', '=', $visitorRoleId)
            ->latest()
            ->get();

        return response()->json([
            'data' => $users->map(function ($user) {
                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'mobile' => $user->mobile,
                    'gender' => ucfirst($user->visitorProfile->gender ?? 'N/A'),
                    'created_at' => $user->created_at->format('d M Y'),

                    // extra fields coming from visitor_profiles table
                    'address' => $user->visitorProfile->address ?? 'N/A',
                    'pincode' => $user->visitorProfile->pincode ?? 'N/A', // <--- Added to API response
                    'age' => $user->visitorProfile->age ?? 'N/A',
                    'updated_at' => $user->updated_at->format('d M Y'),
                ];
            })
        ]);
    }

    // Used by Guest Registration (The form we just fixed)
    public function register(Request $request)
    {
        $request->validate([
            'name' => 'required',
            'mobile' => 'required|digits:10|unique:users,mobile', // Added digits:10
            'address' => 'required',
            'pincode' => 'required|digits:6', // <--- Added Validation
            'gender' => 'required',
            'age' => 'required|integer',
            // 'password' => 'required|confirmed|min:8', // Matches frontend min:8
        ]);

        // Create User
        $user = User::create([
            'name' => $request->name,
            'mobile' => $request->mobile,
            'email' => null,
            // 'password' => Hash::make($request->password),
            // Ensure you assign a role here if needed, e.g.:
            'role_id' => Role::where('name', 'VISITOR')->value('id')
        ]);

        // Create Profile
        VisitorProfile::create([
            'user_id' => $user->id,
            'address' => $request->address,
            'pincode' => $request->pincode, // <--- Added Save Logic
            'gender' => $request->gender,
            'age' => $request->age
        ]);

        return redirect()->route('login')->with('success', 'Registration successful. Please log in.');
    }

    // Legacy/Alternative Method
    public function storeAndShow(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:100',
            'mobile' => 'required|digits:10',
            'id_type' => 'required|string',
            'id_number' => 'required|string|max:100',
            'address' => 'required|string|max:255',
            'pincode' => 'required|digits:6', // <--- Added
            'age' => 'required|integer|min:1|max:120',
            'gender' => 'required|in:male,female,other',
            // 'password' => 'required|string|confirmed|min:8',
        ]);

        $visitor = Visitor::create([
            'name' => $request->name,
            'mobile' => $request->mobile,
            'id_type' => $request->id_type,
            'id_number' => $request->id_number,
            'address' => $request->address,
            'pincode' => $request->pincode, // <--- Added
            'age' => $request->age,
            'gender' => $request->gender,
            // 'password' => bcrypt($request->password),
        ]);

        return redirect()
            ->route('login')
            ->with('success', 'Your visit has been registered successfully.');
    }
}