<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Spatie\Activitylog\Models\Activity;
use Illuminate\Support\Str;

class GlobalActivityController extends Controller
{
    public function show(Request $request, $category, $id)
    {
        // 1. Resolve Model Class
        $modelClass = $this->getModelClass($category);

        // 2. Find Record (support soft deleted records)
        $record = $modelClass::withTrashed()->findOrFail($id);

        // 3. Fetch Logs from the SINGLE table
        $logs = Activity::where('subject_type', $modelClass)
            ->where('subject_id', $id)
            ->whereNotNull('causer_id')
            ->with('causer')
            ->latest()
            ->get();

        return view('activity.log', [
            'title'   => Str::headline($category) . ' Activity',
            'record'  => $record,
            'logs'    => $logs,
            'backUrl' => route($category . '.index') 
        ]);
    }

    private function getModelClass($category)
    {
        // Standard Mapping
        $map = [
            'users'       => \App\Models\User::class,
            'roles'       => \App\Models\Role::class,
            'permissions' => \App\Models\Permission::class,
            'officials'   => \App\Models\Official::class,
            'departments' => \App\Models\Department::class,
            'floors'      => \App\Models\Floor::class,
            'blocks'      => \App\Models\Block::class,
            'buildings'   => \App\Models\Building::class,
            'documents'   => \App\Models\Document::class,
        ];

        if (!isset($map[$category])) {
            abort(404, "Module $category not found");
        }

        return $map[$category];
    }
}