<?php

namespace App\Http\Controllers;

use App\Models\Building;
use App\Services\LogService; // 🔥 Import centralized LogService
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Validation\Rule;

class BuildingController extends Controller
{
    // LIST PAGE
    public function index()
    {
        $this->authorize('viewAny', Building::class);
        return view('buildings.list');
    }

    // DATATABLE DATA
    public function data()
    {
        $this->authorize('viewAny', Building::class);
        $buildings = Building::with(['creator', 'updater']);

        return DataTables::of($buildings)
            ->addColumn('created_by_name', fn($b) => optional($b->creator)->name ?? '-')
            ->addColumn('updated_by_name', fn($b) => optional($b->updater)->name ?? '-')
            ->addColumn('created_at', fn($b) => $b->created_at ? $b->created_at->format('d M, Y') : '-')
            ->make(true);
    }

    // CREATE FORM
    public function create()
    {
        $this->authorize('create', Building::class);
        return view('buildings.create');
    }

    // STORE
    public function store(Request $request)
    {
        $this->authorize('create', Building::class);
        
        $validator = Validator::make($request->all(), [
            // Fix Unique check to ignore deleted records
            'name' => [
                'required', 
                Rule::unique('buildings')->whereNull('deleted_at')
            ],
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $building = Building::create([
            'name' => $request->name,
            'created_by' => auth()->id(),
        ]);

        // 🔥 LOGGING: Created (Medium Priority)
        LogService::log('Created', $building, ['name' => $building->name], 'medium');

        return response()->json([
            'success' => 'Building added successfully',
            'building' => $building
        ]);
    }

    // EDIT FORM
    public function edit($id)
    {
        $this->authorize('update', Building::class);
        $buildings = Building::findOrFail($id);
        return view('buildings.edit', ['buildings' => $buildings]);
    }

    // UPDATE
    public function update($id, Request $request)
    {
        $building = Building::findOrFail($id);

        $permission = Building::findOrFail($id);
        $this->authorize('update', $permission);
        $validator = Validator::make($request->all(), [
            'name' => [
                'required',
                // Ignore current ID and deleted records
                Rule::unique('buildings')->ignore($id)->whereNull('deleted_at')
            ],
        ]);

        if ($validator->fails()) {
            return redirect()->route('buildings.edit', $id)
                ->withErrors($validator)
                ->withInput();
        }

        // 1. Capture Old Data
        $oldName = $building->name;

        // 2. Perform Update
        $building->update([
            'name' => $request->name,
            'updated_by' => auth()->id(),
        ]);

        // 3. Log Changes (High Priority)
        if ($oldName !== $request->name) {
            LogService::log('Updated', $building, [
                'name' => ['from' => $oldName, 'to' => $request->name]
            ], 'high');
        }

        return redirect()
            ->route('buildings.index')
            ->with('success', 'Building edited successfully');
    }

    // DELETE
    public function destroy(Request $request)
    {
        $buildings = Building::find($request->id);
        $this->authorize('delete', $buildings);
        if (!$buildings) {
            return response()->json(['status' => false], 404);
        }

        // 🔥 LOGGING: Deleted (Critical Priority)
        LogService::log('Deleted', $buildings, ['name' => $buildings->name], 'critical');

        $buildings->delete();
        return response()->json(['status' => true]);
    }
}