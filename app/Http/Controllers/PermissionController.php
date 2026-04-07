<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Permission; // 🔥 Use your custom model
use App\Services\LogService; // 🔥 Import the centralized LogService
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Validation\Rule;

class PermissionController extends Controller
{
    // LIST PAGE
    public function index()
    {
        $this->authorize('view permissions');
        return view('permissions.list');
    }

    // DATATABLE JSON
    public function data()
    {
        $this->authorize('view permissions');
        
        // Soft deleted records are excluded automatically by the Trait
        $permissions = Permission::query();

        return DataTables::of($permissions)
            ->addColumn('created_at', function ($permission) {
                return $permission->created_at ? $permission->created_at->format('d M, Y') : '-';
            })
            ->make(true);
    }

    // CREATE FORM
    public function create()
    {
        $this->authorize('create permissions');
        return view('permissions.create');
    }

    // STORE LOGIC
    public function store(Request $request)
    {
        $this->authorize('create permissions');

        $request->validate([
            'name' => [
                'required',
                // Unique rule that ignores deleted records (allows reusing names of deleted perms)
                Rule::unique('permissions')->whereNull('deleted_at')
            ],
        ]);

        $permission = Permission::create([
            'name' => $request->name
        ]);

        // 🔥 LOGGING: Created (Medium Priority)
        LogService::log('Created', $permission, ['name' => $permission->name], 'medium');

        return response()->json([
            'success' => 'Permission added successfully',
        ]);
    }

    // EDIT FORM
    public function edit($id)
    {
        $this->authorize('edit permissions');
        
        $permission = Permission::findOrFail($id);

        return view('permissions.edit', [
            'permissions' => $permission,
        ]);
    }

    // UPDATE LOGIC
    public function update($id, Request $request)
    {
        $this->authorize('edit permissions');

        $permission = Permission::findOrFail($id);

        $request->validate([
            'name' => [
                'required',
                // Unique rule ignoring current ID and deleted records
                Rule::unique('permissions')->ignore($id)->whereNull('deleted_at')
            ],
        ]);

        // 1. Capture Old Data
        $oldName = $permission->name;

        // 2. Perform Update
        $permission->update([
            'name' => $request->name
        ]);

        // 3. Log Changes (High Priority)
        if ($oldName !== $request->name) {
            LogService::log(
                'Updated', 
                $permission, 
                ['name' => ['from' => $oldName, 'to' => $request->name]], 
                'high'
            );
        }

        return redirect()
            ->route('permissions.index')
            ->with('success', 'Permission updated successfully');
    }

    // DELETE LOGIC
    public function destroy(Request $request)
    {
        $this->authorize('delete permissions');

        $permission = Permission::find($request->id);

        if (! $permission) {
            return response()->json(['status' => false, 'message' => 'Record not found'], 404);
        }

        // 🔥 LOGGING: Deleted (Critical Priority)
        LogService::log('Deleted', $permission, ['name' => $permission->name], 'critical');

        // Perform Soft Delete
        $permission->delete();

        return response()->json(['status' => true]);
    }
}