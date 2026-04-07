<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Spatie\Permission\Models\Permission;
use App\Models\Role; // 🔥 MUST use your custom Role model for Soft Deletes
use App\Services\LogService; // 🔥 Import centralized LogService
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Validation\Rule;

class RoleController extends Controller
{
    // LIST ROLES
    public function index(Request $request)
    {
        $this->authorize('view roles');

        if ($request->ajax()) {
            $roles = Role::with('permissions')->latest()->get();

            return DataTables::of($roles)
                ->addColumn('permissions', function ($role) {
                    return $role->permissions->pluck('name')->implode(', ');
                })
                ->addColumn('created_at', fn($role) => $role->created_at->format('Y-m-d H:i'))
                ->addColumn('action', function ($role) {
                    $buttons = '
                    <div class="d-flex align-items-center">
                        <a href="' . route('roles.edit', $role->id) . '" class="btn-icon me-1">
                            <i class="bi bi-pencil"></i>
                        </a>
                        <a href="javascript:;" onclick="deleteRole(' . $role->id . ')" class="btn-icon text-danger">
                            <i class="bi bi-trash"></i>
                        </a>
                    ';

                    if (auth()->user()->can('view roles')) {
                        $buttons .= '
                                    <a href="' . route('global.activity.show', ['table' => 'roles', 'id' => $role->id]) . '"
                                    class="btn-icon text-info"
                                    title="Activity Logs">
                                        <i class="bi bi-clock-history"></i>
                                    </a>';
                    }

                    $buttons .= '</div>';
                    return $buttons;
                })
                ->rawColumns(['action'])
                ->make(true);
        }

        $permissions = Permission::all();
        return view('roles.list', compact('permissions'));
    }

    public function data()
    {
        $this->authorize('view roles');

        // Soft deleted roles are automatically excluded by default
        $roles = Role::with('permissions')->select('roles.*');

        return DataTables::of($roles)
            ->addColumn('created_at', fn($role) => $role->created_at ? $role->created_at->format('d M, Y') : '-')
            ->addColumn('permissions', function ($role) {
                // Return a simple string list or badges
                return $role->permissions->pluck('name')->map(function ($p) {
                    return '<span class="badge bg-label-primary m-1">' . $p . '</span>';
                })->implode(' ');
            })
            ->rawColumns(['permissions']) // Allow HTML for badges
            ->make(true);
    }

    // CREATE FORM
    public function create()
    {
        $this->authorize('create roles');

        $permissions = Permission::whereNull('deleted_at')
            ->orderBy('name', 'ASC')
            ->get();

        return view('roles.create', compact('permissions'));
    }

    // STORE
    public function store(Request $request)
    {
        $this->authorize('create roles');

        $validator = Validator::make($request->all(), [
            'name' => [
                'required',
                // Unique name ignoring soft deleted records
                Rule::unique('roles', 'name')->whereNull('deleted_at')
            ],
            'permission' => 'nullable|array'
        ]);

        if ($validator->fails()) {
            return redirect()
                ->route('roles.create')
                ->withErrors($validator)
                ->withInput();
        }

        $role = Role::create(['name' => $request->name]);

        if (!empty($request->permission)) {
            $role->syncPermissions($request->permission);
        }

        // 🔥 LOGGING: Created (Medium Priority)
        LogService::log('Created', $role, [
            'name' => $role->name,
            'permissions_count' => count($request->permission ?? [])
        ], 'medium');

        return redirect()
            ->route('roles.index')
            ->with('success', 'Role added successfully');
    }

    // EDIT FORM
    public function edit($id)
    {
        $this->authorize('edit roles');

        $role = Role::findOrFail($id);

        // Only active permissions
        $permissions = Permission::whereNull('deleted_at')
            ->orderBy('name', 'ASC')
            ->get();

        // Only active permissions already assigned
        $hasPermissions = $role->permissions()
            ->whereNull('permissions.deleted_at')
            ->pluck('name');

        return view('roles.edit', compact('role', 'permissions', 'hasPermissions'));
    }

    // UPDATE
    public function update($id, Request $request)
    {
        $this->authorize('edit roles');

        $role = Role::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'name' => [
                'required',
                // Unique name ignoring current ID and soft deleted records
                Rule::unique('roles', 'name')->ignore($id)->whereNull('deleted_at')
            ],
            'permission' => 'nullable|array'
        ]);

        if ($validator->fails()) {
            return redirect()
                ->route('roles.edit', $id)
                ->withErrors($validator)
                ->withInput();
        }

        // 1. Capture Old State
        $oldName = $role->name;
        $oldPermissions = $role->permissions->pluck('name')->sort()->values()->toArray();

        // 2. Perform Updates
        $role->update(['name' => $request->name]);
        $role->syncPermissions($request->permission ?? []);

        // 3. Capture New State
        $newPermissions = $role->refresh()->permissions->pluck('name')->sort()->values()->toArray();

        // 4. Calculate Changes
        $changes = [];
        if ($oldName !== $request->name) {
            $changes['name'] = ['from' => $oldName, 'to' => $request->name];
        }

        // Calculate Permission Diff
        if ($oldPermissions !== $newPermissions) {
            $added = array_values(array_diff($newPermissions, $oldPermissions));
            $removed = array_values(array_diff($oldPermissions, $newPermissions));

            if (!empty($added))
                $changes['permissions_added'] = $added;
            if (!empty($removed))
                $changes['permissions_removed'] = $removed;
        }

        // 🔥 LOGGING: Updated (High Priority)
        if (!empty($changes)) {
            LogService::log('Updated', $role, $changes, 'high');
        }

        return redirect()
            ->route('roles.index')
            ->with('success', 'Role edited successfully');
    }

    // DELETE
    public function destroy($id)
    {
        $this->authorize('delete roles');

        $role = Role::findOrFail($id);

        // 🔥 LOGGING: Deleted (Critical Priority)
        LogService::log('Deleted', $role, ['name' => $role->name], 'critical');

        // Soft Delete (Supported by your custom App\Models\Role)
        $role->delete();

        return response()->json(['status' => true]);
    }
}