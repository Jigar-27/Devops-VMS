<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Block;
use App\Models\Department;
use App\Models\Document;
use App\Models\Floor;
use App\Models\Official;
use App\Models\Photo;
use App\Models\Qr;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\Visit;
use App\Models\VisitorPass;
use App\Notifications\NewVisitRequest;
use Carbon\Carbon;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Writer\PngWriter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class VisitApiController extends Controller
{
    public function checkVisitorMobile(string $mobile)
    {
        $mobile = trim($mobile);
        if ($mobile === '') {
            return response()->json([
                'status' => true,
                'data' => [],
            ]);
        }

        $visitors = User::query()
            ->with('visitorProfile:id,user_id,address,pincode,age,gender')
            ->where('mobile', $mobile)
            ->where(function ($query) {
                $query
                    ->whereHas('roles', function ($roleQuery) {
                        $roleQuery->where('name', 'VISITOR');
                    })
                    ->orWhereHas('role', function ($roleQuery) {
                        $roleQuery->where('name', 'VISITOR');
                    });
            })
            ->orderBy('name')
            ->get();

        return response()->json([
            'status' => true,
            'data' => $visitors->map(function (User $user) {
                return [
                    'id' => $user->id,
                    'name' => (string) $user->name,
                    'mobile' => $user->mobile,
                    'id_type' => $user->visitorProfile?->id_type ?? 'N/A',
                ];
            })->values(),
        ]);
    }

    public function createData(int $visitorId)
    {
        $visitor = User::query()
            ->with('visitorProfile:id,user_id,address,pincode,age,gender')
            ->findOrFail($visitorId);

        return response()->json([
            'status' => true,
            'data' => [
                'visitor' => [
                    'id' => $visitor->id,
                    'name' => (string) $visitor->name,
                    'mobile' => $visitor->mobile,
                    'id_type' => $visitor->visitorProfile?->id_type ?? 'N/A',
                ],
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

    public function floorsByDepartment(int $departmentId)
    {
        $floors = Floor::query()
            ->with('block.buildings')
            ->whereHas('departments', function ($query) use ($departmentId) {
                $query->where('department_id', $departmentId);
            })
            ->orderBy('name')
            ->get();

        return response()->json([
            'status' => true,
            'data' => $floors->map(function (Floor $floor) {
                return [
                    'id' => $floor->id,
                    'name' => $floor->name,
                    'block_name' => $floor->block->name ?? '-',
                    'building_name' => $floor->block
                        ? $floor->block->buildings->pluck('name')->join(', ')
                        : '-',
                ];
            })->values(),
        ]);
    }

    public function blocksByFloor(int $floorId)
    {
        $floor = Floor::query()->with('block')->find($floorId);
        if (!$floor || !$floor->block) {
            return response()->json([
                'status' => true,
                'data' => [],
            ]);
        }

        return response()->json([
            'status' => true,
            'data' => [
                [
                    'id' => $floor->block->id,
                    'name' => $floor->block->name,
                ],
            ],
        ]);
    }

    public function buildingsByBlock(int $blockId)
    {
        $block = Block::query()->with('buildings')->find($blockId);
        if (!$block) {
            return response()->json([
                'status' => true,
                'data' => [],
            ]);
        }

        return response()->json([
            'status' => true,
            'data' => $block->buildings->map(function ($building) {
                return [
                    'id' => $building->id,
                    'name' => $building->name,
                ];
            })->values(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'visitor_id' => ['required', 'exists:users,id'],
            'official_id' => ['nullable', 'exists:officials,id'],
            'department_id' => ['required', 'exists:departments,id'],
            'floor_id' => ['nullable', 'exists:floors,id'],
            'block_id' => ['nullable', 'exists:blocks,id'],
            'building_id' => ['nullable', 'exists:buildings,id'],
            'visit_date' => ['required', 'date'],
            'visitor_count' => ['required', 'integer', 'min:1'],
            'purpose' => ['required', 'string'],
            'document_id' => ['nullable', 'exists:documents,id'],
            'document_number' => ['nullable', 'string', 'max:255'],
            'photo' => ['nullable', 'string'],
            'has_vehicle' => ['nullable', 'in:yes,no'],
            'vehicle_type' => ['nullable', 'required_if:has_vehicle,yes', 'string', 'max:255'],
            'registration_number' => ['nullable', 'required_if:has_vehicle,yes', 'string', 'max:255'],
        ]);

        DB::beginTransaction();

        try {
            $departmentName = Department::query()
                ->where('id', $validated['department_id'])
                ->value('name');
            $floorName = $validated['floor_id']
                ? Floor::query()->where('id', $validated['floor_id'])->value('name')
                : null;
            $blockName = $validated['block_id']
                ? Block::query()->where('id', $validated['block_id'])->value('name')
                : null;
            $buildingName = $validated['building_id']
                ? DB::table('buildings')->where('id', $validated['building_id'])->value('name')
                : null;

            $qr = Qr::query()->create([
                'qr_token' => (string) Str::uuid(),
            ]);

            $photoId = null;
            if (!empty($validated['photo'])) {
                $photo = Photo::query()->create([
                    'file_path' => $validated['photo'],
                ]);
                $photoId = $photo->id;
            }

            $vehicleId = null;
            if (($validated['has_vehicle'] ?? 'no') === 'yes') {
                $vehicle = Vehicle::query()->create([
                    'vehicle_type' => $validated['vehicle_type'],
                    'registration_number' => $validated['registration_number'],
                ]);
                $vehicleId = $vehicle->id;
            }

            $visitId = DB::table('visits')->insertGetId([
                'visitor_id' => $validated['visitor_id'],
                'official_id' => $validated['official_id'] ?? null,
                'department' => $departmentName ?? 'N/A',
                'floor' => $floorName ?? 'N/A',
                'block' => $blockName ?? 'N/A',
                'building' => $buildingName ?? 'N/A',
                'visit_date' => $validated['visit_date'],
                'visitor_count' => $validated['visitor_count'],
                'purpose' => $validated['purpose'],
                'document_id' => $validated['document_id'] ?? null,
                'document_number' => $validated['document_number'] ?? null,
                'vehicle_id' => $vehicleId,
                'photo_id' => $photoId,
                'created_by' => optional($request->user())->id ?? optional(auth()->user())->id,
                'qr_id' => $qr->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $pass = VisitorPass::query()->create([
                'visit_id' => $visitId,
                'pass_number' => 'PASS-' . strtoupper(Str::random(8)),
                'issued_at' => now(),
                'issued_by' => optional($request->user())->id ?? optional(auth()->user())->id,
            ]);

            DB::table('visits')
                ->where('id', $visitId)
                ->update(['pass_id' => $pass->id, 'updated_at' => now()]);

            if (!empty($validated['official_id'])) {
                $visit = Visit::query()->find($visitId);
                $official = Official::query()->with('assistant')->find($validated['official_id']);
                if ($visit && $official && $official->assistant) {
                    $official->assistant->notify(new NewVisitRequest($visit));
                }
            }

            DB::commit();

            $visit = Visit::query()
                ->with(['visitor:id,name', 'official:id,name', 'qr:id,qr_token', 'visitorPass'])
                ->findOrFail($visitId);

            return response()->json([
                'status' => true,
                'message' => 'Visit created successfully.',
                'data' => $this->formatVisit($visit, $request),
            ], 201);
        } catch (\Throwable $error) {
            DB::rollBack();
            logger()->error('ADMIN API VISIT STORE FAILED', [
                'error' => $error->getMessage(),
            ]);

            return response()->json([
                'status' => false,
                'message' => 'Something went wrong while creating visit.',
            ], 500);
        }
    }

    public function index(Request $request)
    {
        return $this->listVisits($request, false);
    }

    public function today(Request $request)
    {
        return $this->listVisits($request, true);
    }

    public function approve(Request $request, int $id)
    {
        $visit = Visit::query()->findOrFail($id);
        $this->authorize('approve', $visit);

        if (!$visit->approved_at) {
            $visit->approved_at = now();
            $visit->save();
        }

        $visit->load(['visitor:id,name', 'official:id,name', 'qr:id,qr_token', 'visitorPass']);

        return response()->json([
            'status' => true,
            'message' => 'Visit approved successfully.',
            'data' => $this->formatVisit($visit, $request),
        ]);
    }

    public function allowEntry(Request $request, int $id)
    {
        $visit = Visit::query()->findOrFail($id);
        $this->authorize('allowEntry', $visit);

        if ($visit->allowed_at) {
            return response()->json([
                'status' => false,
                'message' => 'Visitor already allowed.',
            ], 400);
        }

        $visit->allowed_at = now();
        if (!$visit->approved_at) {
            $visit->approved_at = now();
        }
        $visit->save();

        $visit->load(['visitor:id,name', 'official:id,name', 'qr:id,qr_token', 'visitorPass']);

        return response()->json([
            'status' => true,
            'message' => 'Visitor entry allowed successfully.',
            'data' => $this->formatVisit($visit, $request),
        ]);
    }

    public function qrImage(string $token)
    {
        $qrCode = new QrCode(
            data: $token,
            encoding: new Encoding('UTF-8'),
            errorCorrectionLevel: ErrorCorrectionLevel::Low,
            size: 300,
            margin: 10,
            roundBlockSizeMode: RoundBlockSizeMode::Margin
        );

        $writer = new PngWriter();
        $result = $writer->write($qrCode);

        return response($result->getString())
            ->header('Content-Type', $result->getMimeType());
    }

    private function listVisits(Request $request, bool $todayOnly)
    {
        $perPage = min(max((int) $request->integer('per_page', 10), 1), 100);
        $search = trim((string) $request->query('search', ''));

        $query = Visit::query()
            ->with([
                'visitor:id,name',
                'official:id,name',
                'qr:id,qr_token',
                'visitorPass:id,visit_id,pass_number,issued_at,issued_by',
            ])
            ->latest('id');

        if ($todayOnly) {
            $query->whereDate('visit_date', Carbon::today()->toDateString());
        }

        if ($search !== '') {
            $query->where(function ($visitQuery) use ($search) {
                $visitQuery
                    ->where('purpose', 'like', '%' . $search . '%')
                    ->orWhere('visit_date', 'like', '%' . $search . '%')
                    ->orWhere('department', 'like', '%' . $search . '%')
                    ->orWhere('floor', 'like', '%' . $search . '%')
                    ->orWhere('block', 'like', '%' . $search . '%')
                    ->orWhere('building', 'like', '%' . $search . '%')
                    ->orWhereHas('visitor', function ($visitorQuery) use ($search) {
                        $visitorQuery->where('name', 'like', '%' . $search . '%');
                    })
                    ->orWhereHas('official', function ($officialQuery) use ($search) {
                        $officialQuery->where('name', 'like', '%' . $search . '%');
                    });
            });
        }

        $visits = $query->paginate($perPage);

        return response()->json([
            'status' => true,
            'data' => $visits->getCollection()->map(function (Visit $visit) use ($request) {
                return $this->formatVisit($visit, $request);
            })->values(),
            'meta' => [
                'current_page' => $visits->currentPage(),
                'last_page' => $visits->lastPage(),
                'per_page' => $visits->perPage(),
                'total' => $visits->total(),
            ],
        ]);
    }

    private function formatVisit(Visit $visit, Request $request): array
    {
        $pass = $this->ensureVisitorPass($visit, $request);
        $qrToken = $visit->qr?->qr_token;
        $approvedAtIso = $this->toIsoString($visit->approved_at);
        $allowedAtIso = $this->toIsoString($visit->allowed_at);
        $checkedInAtIso = $allowedAtIso ?: $this->toIsoString($visit->checked_in_at);

        return [
            'id' => $visit->id,
            'visitor_name' => $visit->visitor?->name ?? '-',
            'official_name' => $visit->official?->name ?? '-',
            'purpose' => $visit->purpose ?? '-',
            'visit_date' => optional($visit->visit_date)->toDateString(),
            'approved_at' => $approvedAtIso,
            'allowed_at' => $allowedAtIso,
            'checked_in_at' => $checkedInAtIso,
            'qr_token' => $qrToken ?? '-',
            'qr_image_url' => $qrToken ? url('/api/v1/admin/visits/qr-image/' . $qrToken) : null,
            'pass_id' => $pass?->id,
            'pass_number' => $pass?->pass_number,
            'pass_url' => $pass ? url('/visitor-pass-view/' . $pass->id) : null,
            'building' => $visit->building ?? '-',
            'block' => $visit->block ?? '-',
            'department' => $visit->department ?? '-',
            'floor' => $visit->floor ?? '-',
            'created_at' => optional($visit->created_at)->toISOString(),
            'updated_at' => optional($visit->updated_at)->toISOString(),
        ];
    }

    private function ensureVisitorPass(Visit $visit, Request $request): ?VisitorPass
    {
        if ($visit->relationLoaded('visitorPass') && $visit->visitorPass) {
            return $visit->visitorPass;
        }

        if (!$visit->relationLoaded('visitorPass')) {
            $visit->load('visitorPass');
            if ($visit->visitorPass) {
                return $visit->visitorPass;
            }
        }

        $issuedBy = optional($request->user())->id ?? optional(auth()->user())->id;

        $pass = VisitorPass::query()->create([
            'visit_id' => $visit->id,
            'pass_number' => 'PASS-' . strtoupper(Str::random(8)),
            'issued_at' => now(),
            'issued_by' => $issuedBy,
        ]);

        $visit->pass_id = $pass->id;
        $visit->save();
        $visit->setRelation('visitorPass', $pass);

        return $pass;
    }

    private function toIsoString($value): ?string
    {
        if (!$value) {
            return null;
        }

        if ($value instanceof \DateTimeInterface) {
            return Carbon::instance(\DateTime::createFromInterface($value))->toISOString();
        }

        try {
            return Carbon::parse((string) $value)->toISOString();
        } catch (\Throwable $e) {
            return null;
        }
    }
}
