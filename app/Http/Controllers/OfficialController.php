<?php

namespace App\Http\Controllers;

use App\Models\Official;
use App\Models\Department;
use App\Models\User;
use App\Services\LogService; // 🔥 Import centralized LogService
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Validation\Rule;

class OfficialController extends Controller
{
    public function index()
    {
        $this->authorize('viewAny', Official::class);
        $departments = Department::orderBy('name', 'ASC')->get();
        // Fetch users to populate the Assistant Dropdown
        $users = User::whereHas('role', function ($q) {
            $q->where('name', 'ASSISTANT');
        })
            ->orderBy('name')
            ->get();

        return view('officials.list', compact('departments', 'users'));
    }

    public function data(Request $request)
    {
        $officials = Official::with(['department.floors.block', 'creator', 'updater', 'assistant']);

        return DataTables::of($officials)
            ->addColumn('department_name', fn($o) => $o->department->name ?? '-')
            ->addColumn(
                'floor_name',
                fn($o) =>
                $o->department && $o->department->floors->isNotEmpty()
                ? $o->department->floors->pluck('name')->join(', ')
                : '-'
            )
            ->addColumn(
                'block_name',
                fn($o) =>
                $o->department && $o->department->floors->isNotEmpty()
                ? $o->department->floors->pluck('block.name')->unique()->join(', ')
                : '-'
            )
            ->addColumn('assistant_name', fn($o) => $o->assistant->name ?? '-')
            ->addColumn('created_by_name', fn($o) => $o->creator->name ?? '-')
            ->addColumn('updated_by_name', fn($o) => $o->updater->name ?? '-')
            ->editColumn(
                'created_at',
                fn($o) =>
                $o->created_at ? $o->created_at->format('d M, Y') : '-'
            )
            ->rawColumns(['assistant_name'])
            ->make(true);
    }

    public function store(Request $request)
    {
        $this->authorize('create', Official::class);

        $request->validate([
            'name' => 'required|string|max:255',
            'designation' => 'required|string|max:255',
            'department_id' => 'required|exists:departments,id',
            'email' => [
                'required',
                'email',
                Rule::unique('officials')->whereNull('deleted_at')
            ],
            'mobile_no' => [
                'required',
                'digits:10',
                Rule::unique('officials')->whereNull('deleted_at')
            ],
            'assistant_user_id' => 'nullable|exists:users,id',
        ]);

        try {
            $official = Official::create([
                'name' => $request->name,
                'designation' => $request->designation,
                'department_id' => $request->department_id,
                'email' => $request->email,
                'mobile_no' => $request->mobile_no,
                'assistant_user_id' => $request->assistant_user_id,
                'created_by' => auth()->id(),
            ]);

            // 🔥 LOGGING: Created (Medium Priority)
            LogService::log('Created', $official, [
                'name' => $official->name,
                'designation' => $official->designation,
                'department' => optional($official->department)->name,
            ], 'medium');

            return response()->json(['success' => 'Official created successfully!']);

        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function edit($id)
    {
        $officials = Official::findOrFail($id);
        $this->authorize('update', $officials);

        $departments = Department::orderBy('name')->get();
        $assistants = User::whereHas('role', function ($q) {
            $q->where('name', 'ASSISTANT');
        })
            ->orderBy('name')
            ->get();

        return view('officials.edit', compact('officials', 'departments', 'assistants'));
    }

    public function update(Request $request, $id)
    {
        $official = Official::findOrFail($id);
        $this->authorize('update', $official);
        $request->validate([
            'name' => 'required|string|max:255', // Removed unique name check if not needed, or add back if required
            'designation' => 'required|string|max:255',
            'email' => [
                'required',
                'email',
                Rule::unique('officials')->ignore($id)->whereNull('deleted_at')
            ],
            'mobile_no' => [
                'required',
                'digits:10',
                Rule::unique('officials')->ignore($id)->whereNull('deleted_at')
            ],
            'department_id' => 'required|exists:departments,id',
            'assistant_user_id' => 'nullable|exists:users,id',
        ]);

        // 1. Capture Old Data
        $oldData = $official->only(['name', 'email', 'designation', 'mobile_no', 'department_id', 'assistant_user_id']);

        // 2. Update
        $official->update([
            'name' => $request->name,
            'email' => $request->email,
            'designation' => $request->designation,
            'mobile_no' => $request->mobile_no,
            'department_id' => $request->department_id,
            'assistant_user_id' => $request->assistant_user_id,
            'updated_by' => auth()->id(),
        ]);

        // 3. Compare & Log (High Priority)
        $newData = $official->only(['name', 'email', 'designation', 'mobile_no', 'department_id', 'assistant_user_id']);
        $changes = array_diff_assoc($newData, $oldData);

        if (!empty($changes)) {
            $formattedChanges = [];
            foreach ($changes as $key => $newValue) {
                $formattedChanges[$key] = [
                    'from' => $oldData[$key],
                    'to' => $newValue
                ];
            }

            LogService::log('Updated', $official, $formattedChanges, 'high');
        }

        return redirect()
            ->route('officials.index')
            ->with('success', 'Official updated successfully');
    }

    public function destroy(Request $request)
    {
        $official = Official::find($request->id);
        $this->authorize('delete', $official);
        if (!$official) {
            return response()->json(['status' => false, 'message' => 'Record not found'], 404);
        }

        // 🔥 LOGGING: Deleted (Critical Priority)
        LogService::log('Deleted', $official, ['name' => $official->name], 'critical');

        $official->delete();
        return response()->json(['status' => true]);
    }
}
