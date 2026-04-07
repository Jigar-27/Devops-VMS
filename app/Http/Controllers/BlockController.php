<?php

namespace App\Http\Controllers;

use App\Models\Block;
use App\Models\Building;
use App\Services\LogService;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Validation\Rule;

class BlockController extends Controller
{
    // LIST PAGE
    public function index()
    {
        $this->authorize('viewAny', Block::class);
        $buildings = Building::all();
        return view('blocks.list', compact('buildings'));
    }

    // DATATABLE DATA
    public function data()
    {
        $blocks = Block::with(['buildings', 'creator', 'updater']);

        return DataTables::of($blocks)
            ->addColumn('building_name', function ($block) {
                return $block->buildings->pluck('name')->join(', ') ?: '-';
            })
            ->addColumn('created_by_name', fn($b) => optional($b->creator)->name ?? '-')
            ->addColumn('updated_by_name', fn($b) => optional($b->updater)->name ?? '-')
            ->addColumn('created_at', fn($b) => $b->created_at->format('d M, Y'))
            ->make(true);
    }

    // CREATE FORM
    public function create()
    {
        $this->authorize('create', Block::class);
        $buildings = Building::orderBy('name', 'ASC')->get();
        return view('blocks.create', compact('buildings'));
    }

    // STORE
    public function store(Request $request)
    {
        $this->authorize('create', Block::class);

        $request->validate([
            'name' => 'required|string|max:255',
            'building_id' => 'required|array|min:1',
            'building_id.*' => 'exists:buildings,id',
        ]);

        $block = Block::create([
            'name' => $request->name,
            'created_by' => auth()->id(),
        ]);

        // Attach multiple buildings
        $block->buildings()->attach($request->building_id);

        // 🔥 LOGGING
        LogService::log('Created', $block, [
            'name' => $block->name,
            'buildings' => $block->buildings->pluck('name')->join(', ')
        ], 'medium');

        return response()->json(['success' => true]);
    }

    // EDIT FORM
    public function edit($id)
    {
        $block = Block::findOrFail($id);
        $this->authorize('update', $block);
        $buildings = Building::orderBy('name', 'ASC')->get();

        return view('blocks.edit', compact('block', 'buildings'));
    }

    // UPDATE
    public function update(Request $request, $id)
    {
        $block = Block::findOrFail($id);
        $this->authorize('update', $block);

        $request->validate([
            'name' => [
                'required',
                Rule::unique('blocks')->ignore($block->id)->whereNull('deleted_at')
            ],
            'building_id' => 'required|array|min:1',
            'building_id.*' => 'exists:buildings,id',
        ]);

        // Capture old data for logging
        $oldName = $block->name;
        $oldBuildings = $block->buildings->pluck('name')->join(', ');

        // Update block name
        $block->update([
            'name' => $request->name,
            'updated_by' => auth()->id(),
        ]);

        // Sync buildings (attach/detach automatically)
        $block->buildings()->sync($request->building_id);

        // Log changes
        $newBuildings = $block->buildings->pluck('name')->join(', ');
        $changes = [];
        if ($oldName !== $request->name) {
            $changes['name'] = ['from' => $oldName, 'to' => $request->name];
        }
        if ($oldBuildings !== $newBuildings) {
            $changes['buildings'] = ['from' => $oldBuildings, 'to' => $newBuildings];
        }

        if (!empty($changes)) {
            LogService::log('Updated', $block, $changes, 'high');
        }

        return redirect()->route('blocks.index')->with('success', 'Block updated successfully');
    }

    // DELETE
    public function destroy(Request $request)
    {
        $block = Block::find($request->id);

        if (!$block) {
            return response()->json(['status' => false], 404);
        }

        $this->authorize('delete', $block);

        // 🔥 LOGGING
        LogService::log('Deleted', $block, ['name' => $block->name], 'critical');

        $block->delete();

        return response()->json(['status' => true]);
    }
}
