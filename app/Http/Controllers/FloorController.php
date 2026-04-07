<?php

namespace App\Http\Controllers;

use App\Models\Floor;
use App\Models\Block;
use App\Services\LogService;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Validation\Rule;

class FloorController extends Controller
{
    // LIST PAGE
    public function index()
    {
        $this->authorize('viewAny', Floor::class);
        $blocks = Block::with('buildings')->get();
        return view('floors.list', compact('blocks'));
    }

    // DATATABLE DATA
    public function data()
    {
        $this->authorize('viewAny', Floor::class);

        $floors = Floor::with(['block', 'creator', 'updater']);

        return DataTables::of($floors)
            ->addColumn('block_name', fn($f) => optional($f->block)->name ?? '-')
            ->addColumn('created_by_name', fn($f) => optional($f->creator)->name ?? '-')
            ->addColumn('updated_by_name', fn($f) => optional($f->updater)->name ?? '-')
            ->addColumn('created_at', fn($f) => $f->created_at ? $f->created_at->format('d M, Y') : '-')
            ->make(true);
    }

    // CREATE FORM
    public function create()
    {
        $this->authorize('create', Floor::class);
        $blocks = Block::orderBy('name', 'ASC')->get();
        return view('floors.create', compact('blocks'));
    }

    // STORE
    public function store(Request $request)
    {
        $this->authorize('create', Floor::class);

        $request->validate([
            'name' => 'required|string|max:255',
            'block_id' => 'required|exists:blocks,id',
        ]);

        $floor = Floor::create([
            'name' => $request->name,
            'block_id' => $request->block_id,
            'created_by' => auth()->id(),
        ]);

        // 🔥 LOGGING: Created
        LogService::log('Created', $floor, [
            'name' => $floor->name,
            'block' => optional($floor->block)->name
        ], 'medium');

        if ($request->ajax()) {
            return response()->json(['success' => 'Floor created successfully!']);
        }

        return redirect()->route('floors.index')->with('success', 'Floor created successfully');
    }

    // EDIT FORM
    public function edit($id)
    {
        $floor = Floor::findOrFail($id);
        $this->authorize('update', $floor);
        $blocks = Block::orderBy('name', 'ASC')->get();

        return view('floors.edit', compact('floor', 'blocks'));
    }

    // UPDATE
    public function update($id, Request $request)
    {
        $floor = Floor::findOrFail($id);
        $this->authorize('update', $floor);

        $request->validate([
            'name' => [
                'required',
                Rule::unique('floors')
                    ->where(function ($query) use ($request) {
                        return $query->where('block_id', $request->block_id)
                                     ->whereNull('deleted_at');
                    })
                    ->ignore($floor->id),
            ],
            'block_id' => 'required|exists:blocks,id',
        ]);

        // Capture old data
        $oldName = $floor->name;
        $oldBlockId = $floor->block_id;
        $oldBlockName = optional($floor->block)->name;

        // Update floor
        $floor->update([
            'name' => $request->name,
            'block_id' => $request->block_id,
            'updated_by' => auth()->id(),
        ]);

        // Calculate changes
        $changes = [];

        if ($oldName !== $request->name) {
            $changes['name'] = ['from' => $oldName, 'to' => $request->name];
        }

        if ($oldBlockId != $request->block_id) {
            $newBlockName = Block::find($request->block_id)->name ?? 'Unknown';
            $changes['block'] = ['from' => $oldBlockName, 'to' => $newBlockName];
        }

        // 🔥 LOGGING: Updated
        if (!empty($changes)) {
            LogService::log('Updated', $floor, $changes, 'high');
        }

        return redirect()->route('floors.index')->with('success', 'Floor updated successfully');
    }

    // DELETE
    public function destroy(Request $request)
    {
        $floor = Floor::find($request->id);

        if (!$floor) {
            return response()->json(['status' => false], 404);
        }

        $this->authorize('delete', $floor);

        // 🔥 LOGGING: Deleted
        LogService::log('Deleted', $floor, ['name' => $floor->name], 'critical');

        $floor->delete();

        return response()->json(['status' => true]);
    }
}
