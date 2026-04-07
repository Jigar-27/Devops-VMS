<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Spatie\Activitylog\Models\Activity;
use Yajra\DataTables\Facades\DataTables;
use Carbon\Carbon;

class ActivityLogController extends Controller
{
    public function data(Request $request)
    {
        $query = Activity::with('causer')->latest();

        // Priority filter
        if ($request->filled('priority')) {
            $query->where('priority', $request->priority);
        }

        return DataTables::of($query)

            // Virtual column
            ->addColumn('user_name', function ($log) {
                return $log->causer->name ?? 'System';
            })

            // ✅ FIX: enable search on user_name (relationship)
            ->filterColumn('user_name', function ($query, $keyword) {
                $query->whereHas('causer', function ($q) use ($keyword) {
                    $q->where('name', 'LIKE', "%{$keyword}%");
                });
            })

            // Description column
            ->editColumn('description', function ($log) {
                $user = $log->causer->name ?? 'System';
                return "User <strong>{$user}</strong> " . strtolower($log->description) . ".";
            })

            // Time column
            ->editColumn('created_at', function ($log) {
                return $log->created_at->format('m/d/Y');
            })

            ->rawColumns(['description'])

            ->make(true);
    }
}