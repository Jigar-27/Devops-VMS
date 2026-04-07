<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Floor;
use App\Services\LogService; // 🔥 Import centralized LogService
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class DepartmentController extends Controller
{
    public function index()
    {
        $this->authorize('viewAny', Department::class);
        // Feth floors for the checkbox list in the Offcanvas
        $floors = Floor::with('block.buildings')->get();
        return view('departments.list', compact('floors'));
    }

    public function data()
    {
        $this->authorize('viewAny', Department::class);
        // Eager load relationships to prevent N+1 issues
        $departments = Department::with(['floors.block', 'creator', 'updater']);

        return DataTables::of($departments)
            ->addColumn('floor_name', fn($d) => $d->floors->isNotEmpty() ? $d->floors->pluck('name')->join(', ') : '-')
            ->addColumn('block_name', fn($d) => $d->floors->isNotEmpty() ? $d->floors->pluck('block.name')->unique()->join(', ') : '-')
            ->addColumn('created_by_name', fn($d) => $d->creator->name ?? '-')
            ->addColumn('updated_by_name', fn($d) => $d->updater->name ?? '-')
            ->addColumn('created_at', fn($d) => $d->created_at ? $d->created_at->format('d M, Y') : '-')
            ->make(true);
    }

    public function create()
    {
        $this->authorize('create', Department::class);
        $floors = Floor::orderBy('name', 'ASC')->get();
        return view('departments.create', compact('floors'));
    }

    public function store(Request $request)
    {
        $this->authorize('create', Department::class);

        $request->validate([
            // Fix Unique check to ignore deleted records
            'name' => [
                'required', 'string', 'max:255',
                Rule::unique('departments')->whereNull('deleted_at')
            ],
            'floor_id' => 'required|array',
            'floor_id.*' => 'exists:floors,id',
        ]);

        try {
            DB::beginTransaction();

            $department = Department::create([
                'name' => $request->name,
                'created_by' => auth()->id(),
            ]);

            $department->floors()->sync($request->floor_id);

            // 🔥 LOGGING: Created (Medium Priority)
            LogService::log('Created', $department, [
                'name' => $department->name,
                'floors_count' => count($request->floor_id)
            ], 'medium');

            DB::commit();

            if ($request->ajax()) {
                return response()->json(['success' => 'Department created successfully!']);
            }
            return redirect()->route('departments.index')->with('success', 'Department created successfully');

        } catch (\Exception $e) {
            DB::rollBack();
            if ($request->ajax()) {
                return response()->json(['message' => $e->getMessage()], 500);
            }
            return back()->with('error', $e->getMessage());
        }
    }

    public function edit($id)
    {
        $departments = Department::with('floors')->findOrFail($id);
        $this->authorize('update', $departments);

        $floors = Floor::orderBy('name', 'ASC')->get();
        return view('departments.edit', compact('departments', 'floors'));
    }

    public function update(Request $request, $id)
    {
        $department = Department::findOrFail($id);
        $this->authorize('update', $department);

        $request->validate([
            'name' => [
                'required', 'string', 'max:255',
                Rule::unique('departments')->ignore($id)->whereNull('deleted_at')
            ],
            'floor_id' => 'required|array',
            'floor_id.*' => 'exists:floors,id',
        ]);

        // 1. Capture Old Data
        $oldName = $department->name;
        $oldFloors = $department->floors->pluck('id')->sort()->values()->toArray();

        // 2. Perform Update
        $department->update([
            'name' => $request->name,
            'updated_by' => auth()->id(),
        ]);
        $department->floors()->sync($request->floor_id);

        // 3. Capture New Data
        $newFloors = collect($request->floor_id)->sort()->values()->toArray();

        // 4. Calculate Changes
        $changes = [];
        if ($oldName !== $request->name) {
            $changes['name'] = ['from' => $oldName, 'to' => $request->name];
        }
        if ($oldFloors !== $newFloors) {
            // Helper to find names for the IDs for better logs (optional)
            $oldFloorNames = Floor::whereIn('id', $oldFloors)->pluck('name')->toArray();
            $newFloorNames = Floor::whereIn('id', $newFloors)->pluck('name')->toArray();
            
            $changes['floors'] = [
                'from' => implode(', ', $oldFloorNames),
                'to'   => implode(', ', $newFloorNames)
            ];
        }

        // 🔥 LOGGING: Updated (High Priority)
        if (!empty($changes)) {
            LogService::log('Updated', $department, $changes, 'high');
        }

        return redirect()->route('departments.index')->with('success', 'Department updated successfully');
    }

    public function destroy(Request $request)
    {

        $department = Department::find($request->id);
        $this->authorize('delete', $department);

        if (!$department) {
            return response()->json(['message' => 'Record not found'], 404);
        }

        // 🔥 LOGGING: Deleted (Critical Priority)
        LogService::log('Deleted', $department, ['name' => $department->name], 'critical');

        $department->floors()->detach();
        $department->delete();

        return response()->json(['status' => true]);
    }
}