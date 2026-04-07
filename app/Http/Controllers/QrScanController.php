<?php

namespace App\Http\Controllers;

use App\Models\Visit;
use Illuminate\Http\Request;

class QrScanController extends Controller
{
    public function show()
    {
        return view('visitor.scan', [
            'officials' => \App\Models\Official::all(),
        ]);
    }

    public function lookup(Request $request)
    {
        $request->validate([
            'token' => 'required|string'
        ]);

        $visit = Visit::with('qr')
            ->whereHas('qr', fn ($q) =>
                $q->where('qr_token', $request->token)
            )
            ->first();

        if (!$visit) {
            return response()->json([
                'status' => false,
                'message' => 'Invalid or expired QR code'
            ], 404);
        }

        return response()->json([
            'status' => true,
            'data' => [
                'visitor_id'    => $visit->visitor_id,
                'visit_date'    => optional($visit->visit_date)->format('Y-m-d'),
                'visitor_count' => $visit->visitor_count,
                'purpose'       => $visit->purpose,
                'department'    => $visit->department,
                'block'         => $visit->block,
                'floor'         => $visit->floor,
                'building'      => $visit->building,
            ]
        ]);
    }
}
