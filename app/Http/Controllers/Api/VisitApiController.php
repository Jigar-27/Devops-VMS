<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Document;
use App\Models\Official;
use App\Models\Qr;
use App\Models\Visit;
use App\Models\VisitorPass;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class VisitApiController extends Controller
{
    public function createData()
    {
        return response()->json([
            'status' => true,
            'data' => [
                'officials' => Official::query()
                    ->select('id', 'name')
                    ->orderBy('name')
                    ->get(),
                'departments' => Department::query()
                    ->select('id', 'name')
                    ->orderBy('name')
                    ->get(),
                'documents' => Document::query()
                    ->select('id', 'document_type')
                    ->orderBy('document_type')
                    ->get(),
            ],
        ]);
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $perPage = (int) $request->integer('per_page', 10);
        $perPage = max(1, min($perPage, 100));

        $query = Visit::with([
            'qr',
            'visitorPass',
            'photo',
            'vehicle',
            'visitor',
            'official',
        ])->where('visitor_id', $user->id);

        if ($request->filled('updated_from')) {
            $query->where('updated_at', '>=', $request->updated_from);
        }

        $visits = $query
            ->orderBy('updated_at', 'desc')
            ->paginate($perPage)
            ->appends($request->query());

        return response()->json([
            'status' => true,
            'data'   => $visits
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'official_id' => ['nullable', 'exists:officials,id'],
            'department_id' => ['required', 'exists:departments,id'],
            'visit_date' => ['required', 'date'],
            'visitor_count' => ['nullable', 'integer', 'min:1'],
            'purpose' => ['required', 'string'],
            'document_id' => ['nullable', 'exists:documents,id'],
            'document_number' => ['nullable', 'string', 'max:255'],
        ]);

        DB::beginTransaction();

        try {
            $departmentName = Department::query()
                ->where('id', $validated['department_id'])
                ->value('name');

            $qr = Qr::create([
                'qr_token' => (string) Str::uuid(),
            ]);

            $visitId = DB::table('visits')->insertGetId([
                'visitor_id' => $user->id,
                'official_id' => $validated['official_id'] ?? null,
                'department' => $departmentName,
                'visit_date' => $validated['visit_date'],
                'visitor_count' => $validated['visitor_count'] ?? 1,
                'purpose' => $validated['purpose'],
                'document_id' => $validated['document_id'] ?? null,
                'document_number' => $validated['document_number'] ?? null,
                'qr_id' => $qr->id,
                'created_by' => $user->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $pass = VisitorPass::create([
                'visit_id' => $visitId,
                'pass_number' => 'PASS-' . strtoupper(Str::random(8)),
                'issued_at' => now(),
                'issued_by' => $user->id,
            ]);

            DB::table('visits')
                ->where('id', $visitId)
                ->update(['pass_id' => $pass->id, 'updated_at' => now()]);

            DB::commit();

            return response()->json([
                'status' => true,
                'message' => 'Visit created successfully',
                'data' => [
                    'visit_id' => $visitId,
                    'pass_id' => $pass->id,
                    'qr_token' => $qr->qr_token,
                ],
            ], 201);
        } catch (\Throwable $e) {
            DB::rollBack();

            logger()->error('API VISIT STORE FAILED', [
                'visitor_id' => $user->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'status' => false,
                'message' => 'Something went wrong',
            ], 500);
        }
    }
}
