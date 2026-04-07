<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Yajra\DataTables\Facades\DataTables;
use App\Services\LogService;

class UserController extends Controller
{
    // List users
    public function index(Request $request)
    {
        $this->authorize('view users');

        if ($request->ajax()) {

            // Get VISITOR role id
            $visitorRoleId = Role::where('name', 'VISITOR')->value('id');

            $users = User::with(['roles', 'permissions', 'visitorProfile'])
                ->where('role_id', '!=', $visitorRoleId)
                ->latest()
                ->get();

            return DataTables::of($users)
                ->addColumn('role', fn($user) => optional($user->roles->first())->name ?? '')
                ->addColumn(
                    'permissions',
                    fn($user) => $user->getAllPermissions()->pluck('name')->implode(', ')
                )
                ->addColumn('action', function ($user) {

                    $buttons = '
                        <div class="d-flex align-items-center">
                            <a href="' . route('users.edit', $user->id) . '" class="btn-icon me-1">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <a href="javascript:;" onclick="deleteUser(' . $user->id . ')" class="btn-icon text-danger me-1">
                                <i class="bi bi-trash"></i>
                            </a>';

                    if (auth()->user()->can('view users')) {
                        $buttons .= '
                            <a href="' . route('global.activity.show', ['table' => 'users', 'id' => $user->id]) . '"
                               class="btn-icon text-info"
                               title="Activity Logs">
                                <i class="bi bi-clock-history"></i>
                            </a>';
                    }

                    return $buttons . '</div>';
                })
                ->rawColumns(['action'])
                ->make(true);
        }

        $roles = Role::assignable()
            ->where('name', '!=', 'VISITOR')
            ->orderBy('name')
            ->get();

        return view('users.list', compact('roles'));
    }

    // Create user form
    public function create()
    {
        $this->authorize('create users');

        $roles = Role::assignable()->orderBy('name')->get();

        return view('users.create', compact('roles'));
    }

    // Store user
    public function store(Request $request)
    {
        $this->authorize('create users');

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users',
            'password' => 'required|min:6',
            'role_id' => [
                'required',
                Rule::exists('roles', 'id')
                    ->whereNull('deleted_at')
                    ->where('name', '!=', 'VISITOR'),
            ],
        ]);

        $role = Role::assignable()->findOrFail($request->role_id);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role_id' => $role->id,
        ]);

        $user->assignRole($role);

        LogService::log('Created', $user, [
            'name' => $user->name,
            'email' => $user->email,
            'role' => $role->name,
        ], 'medium');

        return redirect()
            ->route('users.index')
            ->with('success', 'User added successfully.');
    }

    // Edit user
    public function edit($id)
    {
        $this->authorize('edit users');

        $user = User::findOrFail($id);

        $roles = Role::assignable()->orderBy('name')->get();

        $userRole = $user->roles()
            ->where('name', '!=', 'VISITOR')
            ->pluck('id')
            ->first();

        return view('users.edit', compact('user', 'roles', 'userRole'));
    }

    // Update user
    public function update(Request $request, $id)
    {
        $this->authorize('edit users');

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $id,
            'password' => 'nullable|min:6',
            'role_id' => [
                'required',
                Rule::exists('roles', 'id')
                    ->whereNull('deleted_at')
                    ->where('name', '!=', 'VISITOR'),
            ],
        ]);

        $user = User::findOrFail($id);
        $changes = [];

        $oldRole = optional($user->roles->first())->name;

        if ($request->filled('password')) {
            $user->password = Hash::make($request->password);
            $changes['password'] = 'Changed';
        }

        $user->name = $request->name;
        $user->email = $request->email;

        $newRole = Role::assignable()->findOrFail($request->role_id);

        if ($oldRole !== $newRole->name) {
            $user->syncRoles([$newRole]);
            $user->role_id = $newRole->id;

            $changes['role'] = [
                'from' => $oldRole,
                'to' => $newRole->name,
            ];
        }

        $user->save();

        if (!empty($changes)) {
            LogService::log('Updated', $user, $changes, 'high');
        }

        return redirect()
            ->route('users.index')
            ->with('success', 'User updated successfully.');
    }

    // Delete user
    public function destroy(Request $request)
    {
        $this->authorize('delete users');

        $user = User::findOrFail($request->id);

        LogService::log('Deleted', $user, [
            'name' => $user->name,
            'email' => $user->email,
        ], 'critical');

        $user->delete();

        return response()->json(['success' => true]);
    }
}
