<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use App\Models\Visit;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\RoundBlockSizeMode;
use App\Models\VisitorPass;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use App\Models\Floor;
use App\Models\Block;
use Carbon\Carbon;
use App\Notifications\NewVisitRequest;
use App\Models\Official;
use App\Models\Qr;
use App\Models\Photo;
use App\Models\Department;
use App\Models\Building;
use App\Models\Document;

class VisitController extends Controller
{
    public function index()
    {
        $this->authorize('viewAny', Visit::class);
        $visits = Visit::orderBy('created_at', 'desc')->get();
        return view('visits.index', compact('visits'));
    }

    public function create($visitorId)
    {
        $this->authorize('create', Visit::class);
        $visitor = \App\Models\User::findOrFail($visitorId);


        $officials = \App\Models\Official::select('id', 'name')->get();
        $documents = \App\Models\Document::select('id', 'document_type')->get();
        $departments = \App\Models\Department::all();
        return view('visits.create', compact('visitor', 'officials', 'documents', 'departments'));
    }

    public function store(Request $request)
    {
        $this->authorize('create', Visit::class);


        $request->validate([
            'visitor_id' => 'required|exists:users,id',
            // 'official_id' => 'required|exists:officials,id',
            'block_id' => 'nullable|exists:blocks,id',
            'floor_id' => 'nullable|exists:floors,id',
            'department_id' => 'nullable|exists:departments,id',
            'building_id' => 'nullable|exists:buildings,id',
            'visit_date' => 'required|date',
            'visitor_count' => 'required|integer|min:1',
            'purpose' => 'required|string',
            'document_id' => 'nullable|exists:documents,id',
            'document_number' => 'nullable|string',
            'photo' => 'nullable|string',
            'has_vehicle' => 'nullable|in:yes,no',
            'vehicle_type' => 'nullable|required_if:has_vehicle,yes',
            'registration_number' => 'nullable|required_if:has_vehicle,yes',
        ]);

        $visitorId = $request->visitor_id;

        DB::beginTransaction();
        try {
            // Resolve department, floor, block
            $department = $request->department ?? DB::table('departments')->where('id', $request->department_id)->value('name');
            $floor = $request->floor ?? DB::table('floors')->where('id', $request->floor_id)->value('name');
            $blockName = 'N/A';
            $buildingNames = 'N/A';

            if ($request->block_id) {
                $block = Block::find($request->block_id);
                $blockName = $block->name ?? 'N/A';
            }

            if ($request->building_id) {
                $buildingNames = DB::table('buildings')
                    ->where('id', $request->building_id)
                    ->value('name') ?? 'N/A';
            }

            // QR generation
            $qrToken = Str::uuid()->toString();
            $qrId = DB::table('qrs')->insertGetId([
                'qr_token' => $qrToken,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Photo
            $photoId = null;
            if ($request->photo) {
                $photoId = DB::table('photos')->insertGetId([
                    'file_path' => $request->photo,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            // Vehicle
            $vehicleId = null;
            if ($request->has_vehicle === 'yes') {
                $vehicleId = DB::table('vehicles')->insertGetId([
                    'vehicle_type' => $request->vehicle_type,
                    'registration_number' => $request->registration_number,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            // Create Visit
            $visitId = DB::table('visits')->insertGetId([
                'visitor_id' => $visitorId,
                'official_id' => $request->official_id,
                'department' => $department ?? 'N/A',
                'floor' => $floor ?? 'N/A',
                'block' => $blockName ?? 'N/A',
                'building' => $buildingNames,
                'visit_date' => $request->visit_date,
                'visitor_count' => $request->visitor_count,
                'purpose' => $request->purpose,
                'document_id' => $request->document_id,
                'document_number' => $request->document_number,
                'vehicle_id' => $vehicleId,
                'photo_id' => $photoId,
                'created_by' => Auth::id(),
                'qr_id' => $qrId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Generate Visitor Pass
            $pass = VisitorPass::create([
                'visit_id' => $visitId,
                'pass_number' => 'PASS-' . strtoupper(Str::random(8)),
                'issued_at' => now(),
                'issued_by' => Auth::id(),
            ]);

            // Update visit with pass_id
            DB::table('visits')->where('id', $visitId)->update(['pass_id' => $pass->id]);

            // Notify official assistant
            if ($request->filled('official_id')) {
                $visit = Visit::find($visitId);
                $official = Official::with('assistant')->find($request->official_id);

                if ($official && $official->assistant) {
                    $official->assistant->notify(new NewVisitRequest($visit));
                }
            }

            DB::commit();

            if (Auth::guard('visitor')->check()) {
                return redirect()->route('visit.qr.show', $visitId)
                    ->with('success', 'Visit saved successfully');
            }

            return redirect()->route('visits.pass.show', $pass->id)
                ->with('success', 'Visitor pass generated successfully');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', $e->getMessage());
        }
    }

    public function storeVisitor(Request $request)
    {
        if (!Auth::guard('visitor')->check()) {
            abort(403, 'Visitor not authenticated');
        }

        $visitorId = Auth::guard('visitor')->id();

        $validated = $request->validate([
            // 'official_id' => 'required|exists:officials,id',
            'department_id' => 'required|exists:departments,id',
            'visit_date' => 'required|date',
            'purpose' => 'required|string',
        ]);

        DB::beginTransaction();

        try {
            // Get department name (model allows `department`, not count/id)
            $departmentName = DB::table('departments')
                ->where('id', $validated['department_id'])
                ->value('name');

            // Create QR FIRST
            $qr = Qr::create([
                'qr_token' => (string) Str::uuid(),
                'status' => 'pending',
            ]);

            // ✅ ONLY PASS FILLABLE FIELDS
            $visitId = DB::table('visits')->insertGetId([
                'visitor_id' => $visitorId,
                'official_id' => $request->official_id,
                'department' => $departmentName,
                'visit_date' => $validated['visit_date'],
                'purpose' => $validated['purpose'],
                'qr_id' => $qr->id,
                'created_by' => $visitorId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $visit = Visit::find($visitId);

            // Create pass AFTER visit exists
            $pass = VisitorPass::create([
                'visit_id' => $visit->id,
                'pass_number' => 'PASS-' . strtoupper(Str::random(8)),
                'issued_at' => now(),
                'issued_by' => $visitorId,
            ]);

            // Update pass_id (allowed by model)
            $visit->update([
                'pass_id' => $pass->id,
            ]);

            DB::commit();

            return redirect()
                ->route('visits.history')
                ->with('success', 'Visit created successfully');

        } catch (\Throwable $e) {
            DB::rollBack();

            logger()->error('VISITOR VISIT STORE FAILED', [
                'visitor_id' => $visitorId,
                'error' => $e->getMessage(),
            ]);

            return back()->with('error', 'Something went wrong');
        }
    }

    public function generatePass(Request $request)
    {
        $request->validate([
            'visit_id' => 'required|exists:visits,id'
        ]);

        $visitId = $request->visit_id;

        // Check if pass already exists
        $existing = VisitorPass::where('visit_id', $visitId)->first();
        if ($existing) {
            return redirect()->route('visits.pass.show', $existing->id);
        }

        $pass = VisitorPass::create([
            'visit_id' => $visitId,
            'pass_number' => 'PASS-' . strtoupper(Str::random(8)),
            'issued_at' => now(),
            'issued_by' => Auth::id(),
        ]);

        return redirect()->route('visits.pass.show', $pass->id);
    }

    public function today()
    {
        return view('visits.today');
    }

    public function todayData()
    {
        $today = Carbon::today()->toDateString();

        $visits = Visit::whereDate('visit_date', $today)
            ->with(['visitor:id,name', 'official:id,name', 'qr', 'visitorPass'])
            ->latest()
            ->get()
            ->map(function ($visit) {
                return [
                    'id' => $visit->id,
                    'visitor_name' => $visit->visitor->name ?? '-',
                    'official_name' => $visit->official->name ?? '-',
                    'purpose' => $visit->purpose,
                    'visit_date' => $visit->visit_date,

                    // 🔥 REQUIRED FOR BUTTON LOGIC
                    'approved_at' => $visit->approved_at,
                    'allowed_at' => $visit->allowed_at,

                    // UI display
                    'checked_in_at' => $visit->allowed_at,

                    'qr_token' => $visit->qr->qr_token ?? '-',
                    'pass_id' => $visit->visitorPass->id ?? null,

                    // Stored names
                    'building' => $visit->building,
                    'block' => $visit->block,
                    'department' => $visit->department,
                    'floor' => $visit->floor,
                ];
            });

        return response()->json(['data' => $visits]);
    }

    public function updateStatus(Request $request, Visit $visit)
    {
        $this->authorize('approve', $visit);

        $request->validate([
            'status' => 'required|in:approved'
        ]);

        // 1. BACKEND SECURITY CHECK
        $user = Auth::user();
        // Get role name safely, uppercase it for comparison
        $userRole = ($user && $user->role) ? strtoupper($user->role->name) : '';

        // Defined Roles allowed to APPROVE
        $allowedRoles = ['ASSISTANT', 'AUTHORIZER', 'ADMIN', 'SUPER_ADMIN'];

        if (!in_array($userRole, $allowedRoles)) {
            return response()->json(['error' => 'Unauthorized action. You do not have permission to approve visits.'], 403);
        }

        // 2. Perform Action
        $visit->approved_at = now();
        $visit->save();

        return response()->json([
            'success' => true,
            'message' => 'Visit approved successfully',
            'approved_at' => $visit->approved_at
        ]);
    }

    public function visits()
    {
        return view('visits.visits');
    }

    public function visitsData()
    {
        $visits = Visit::with(['visitor:id,name', 'official:id,name', 'visitorPass', 'qr'])
            ->latest()
            ->get()
            ->map(function ($visit) {
                $this->authorize('allowEntry', $visit);

                // 🔥 Auto create Visitor Pass if missing
                if (!$visit->visitorPass) {
                    $pass = $visit->visitorPass()->create([
                        'pass_number' => 'PASS-' . strtoupper(Str::random(8)),
                        'issued_at' => now(),
                        'issued_by' => Auth::id(),
                    ]);

                    DB::table('visits')
                        ->where('id', $visit->id)
                        ->update(['pass_id' => $pass->id]);
                    $visit->load('visitorPass');
                }

                return [
                    'id' => $visit->id,
                    'visitor_name' => $visit->visitor->name ?? '-',
                    'official_name' => $visit->official->name ?? '-',
                    'purpose' => $visit->purpose,
                    'visit_date' => $visit->visit_date,
                    'approved_at' => $visit->approved_at,
                    'allowed_at' => $visit->allowed_at,
                    'checked_in_at' => $visit->allowed_at,
                    'qr_token' => $visit->qr->qr_token ?? '-',
                    'pass_id' => $visit->visitorPass->id ?? null,
                ];
            });

        return response()->json(['data' => $visits]);
    }

    public function passes()
    {
        $visits = DB::table('visits')
            ->leftJoin('qrs', 'visits.qr_id', '=', 'qrs.id')
            ->select('visits.*', 'qrs.qr_token')
            ->get();

        return view('visits.passes', compact('visits'));
    }

    public function showGeneratedPass(VisitorPass $pass = null)
    {
        if (!$pass) {
            return redirect()->route('visits.today')->with('error', 'Pass not found');
        }

        $visit = $pass->visit;
        return view('visits.pass', compact('pass', 'visit'));
    }

    public function getFloors($departmentId)
    {
        $floors = Floor::with('block.buildings')
            ->whereHas('departments', fn($q) => $q->where('department_id', $departmentId))
            ->get();

        return response()->json(
            $floors->map(fn($floor) => [
                'id' => $floor->id,
                'name' => $floor->name,
                'block_name' => $floor->block->name ?? '-',
                'building_name' => $floor->block
                    ? $floor->block->buildings->pluck('name')->join(', ')
                    : '-',
            ])
        );
    }

    public function getBlocks($floorId)
    {
        $floor = Floor::with('block')->find($floorId);

        if (!$floor || !$floor->block) {
            return response()->json([]);
        }

        return response()->json([
            [
                'id' => $floor->block->id,
                'name' => $floor->block->name,
            ]
        ]);
    }

    public function getBuildings($blockId)
    {
        $block = Block::with('buildings')->find($blockId);

        if (!$block) {
            return response()->json([]);
        }

        return response()->json(
            $block->buildings->map(fn($b) => [
                'id' => $b->id,
                'name' => $b->name,
            ])
        );
    }

    public function history()
    {
        // Returns the blade file for the history page
        return view('visits.history');
    }

    public function historyData()
    {
        // 1. Get the current user's ID
        $userId = null;
        if (Auth::guard('visitor')->check()) {
            $userId = Auth::guard('visitor')->id();
        } elseif (Auth::guard('web')->check()) {
            $userId = Auth::guard('web')->id();
        }

        if (!$userId) {
            return response()->json(['data' => []]);
        }

        // 2. FIX: Use 'visitor_id' instead of 'user_id'
        $visits = Visit::where('visitor_id', $userId) // <--- CHANGED HERE
            ->with(['visitor:id,name', 'official:id,name', 'qr', 'visitorPass'])
            ->latest()
            ->get()
            ->map(function ($visit) use ($userId) {

                // Auto-create pass logic (kept as is)
                if (!$visit->visitorPass) {
                    $pass = $visit->visitorPass()->create([
                        'pass_number' => 'PASS-' . strtoupper(Str::random(8)),
                        'issued_at' => now(),
                        'issued_by' => $userId,
                    ]);

                    DB::table('visits')
                        ->where('id', $visit->id)
                        ->update(['pass_id' => $pass->id]);

                    $visit->load('visitorPass');
                }

                return [
                    'id' => $visit->id,
                    'visitor_name' => $visit->visitor->name ?? '-',
                    'official_name' => $visit->official->name ?? '-',
                    'purpose' => $visit->purpose,
                    'visit_date' => $visit->visit_date,
                    'checked_in_at' => $visit->allowed_at,
                    'qr_token' => $visit->qr->qr_token ?? '-',
                    'pass_id' => $visit->visitorPass->id ?? null,
                ];
            });

        return response()->json(['data' => $visits]);
    }

    public function getQrImage($token)
    {
        // FIX: Pass all settings into the constructor directly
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

    public function allowEntry($id)
    {
        $visit = Visit::findOrFail($id);

        // 1. BACKEND SECURITY CHECK
        $user = Auth::user();
        $userRole = ($user && $user->role) ? strtoupper($user->role->name) : '';

        // Defined Roles allowed to ALLOW ENTRY
        // Note: 'ASSISTANT' is usually removed from this list based on your requirements
        $allowedRoles = ['AUTHORIZER', 'ADMIN', 'SUPER_ADMIN'];

        if (!in_array($userRole, $allowedRoles)) {
            return response()->json(['error' => 'Unauthorized action. You do not have permission to allow entry.'], 403);
        }

        // 2. Prevent Double Entry
        if ($visit->allowed_at) {
            return response()->json([
                'error' => 'Visitor already allowed'
            ], 400);
        }

        // 3. Perform Action
        $visit->allowed_at = now();
        $visit->save();

        return response()->json([
            'success' => true,
            'message' => 'Visitor entry allowed successfully',
            'allowed_at' => $visit->allowed_at
        ]);
    }
    public function createVisitor()
    {
        $officials = Official::select('id', 'name')->get();
        $documents = \App\Models\Document::select('id', 'document_type')->get();
        $departments = \App\Models\Department::all();

        return view('visitor.visits.create', compact('officials', 'documents', 'departments'));
    }

    public function showQr($visitId)
    {
        $visit = Visit::with('qr')->findOrFail($visitId);

        // Ensure QR exists
        if (!$visit->qr) {
            $qr = Qr::create([
                'qr_token' => (string) Str::uuid(),
            ]);

            DB::table('visits')
                ->where('id', $visit->id)
                ->update(['qr_id' => $qr->id]);

            $visit->load('qr');
        }

        $qrCode = new QrCode(
            data: (string) $visit->qr->qr_token,
            encoding: new Encoding('UTF-8'),
            errorCorrectionLevel: ErrorCorrectionLevel::Low,
            size: 300,
            margin: 10
        );

        $writer = new PngWriter();
        $result = $writer->write($qrCode);

        $qrBase64 = base64_encode($result->getString());

        return view('visitor.visits.qr', compact('visit', 'qrBase64'));
    }

    public function createFromQr($token)
    {
        $qr = Qr::where('qr_token', $token)->first();

        if (!$qr) {
            return redirect()
                ->route('visitor.scan')
                ->with('error', 'Invalid or expired QR code');
        }

        $qrVisit = Visit::with([
            'visitor',
            'department',
            'floor',
            'block',
            'building',
            'photo',
            'document',
            'official',
            'vehicle',
            'visitorPass'   
        ])
        ->where('qr_id', $qr->id)
        ->first();

        if (!$qrVisit) {
            return redirect()
                ->route('visitor.scan')
                ->with('error', 'No visit found for this QR');
        }

        /*
        |--------------------------------------------------------------------------
        | 🚀 CHECK STATUS FIRST
        |--------------------------------------------------------------------------
        */

        if ($qr->status === 'confirmed') {

            // If pass already exists → show it
            if ($qrVisit->visitorPass) {
                return redirect()->route('visits.pass.show', $qrVisit->visitorPass->id);
            }

            // If pass not created yet → generate it
            return redirect()->route('visits.pass.generate', ['visit_id' => $qrVisit->id]);
        }

        /*
        |--------------------------------------------------------------------------
        | Only pending QR should reach below
        |--------------------------------------------------------------------------
        */

        $department = $qrVisit->getRelation('department');
        $floor = $qrVisit->getRelation('floor');
        $block = $qrVisit->getRelation('block');
        $building = $qrVisit->getRelation('building');

        $qrVisit->department = $department?->name;
        $qrVisit->floor = $floor?->name;
        $qrVisit->block = $block?->name;
        $qrVisit->building = $building?->name;

        $qrVisit->photo_id = $qrVisit->photo?->id;
        $qrVisit->document_id = $qrVisit->document?->id;
        $qrVisit->document_number = $qrVisit->document?->document_number ?? $qrVisit->document_number;

        $departments = \App\Models\Department::all();
        $officials = Official::select('id', 'name')->get();
        $documents = Document::select('id', 'document_type')->get();

        return view('visits.create_from_qr', compact(
            'qrVisit',
            'departments',
            'officials',
            'documents'
        ));
    }

    public function updateVisit(Request $request, Visit $visit)
    {
        $this->authorize('update', $visit);

        // Convert IDs → names
        $visit->department = Department::find($request->department_id)?->name;
        $visit->floor = Floor::find($request->floor_id)?->name;
        $visit->block = Block::find($request->block_id)?->name;
        $visit->building = Building::find($request->building_id)?->name;

        $visit->document_id = $request->document_id;
        $visit->document_number = $request->document_number;

        // Visitor count
        if ($request->filled('visitor_count')) {
            $visit->visitor_count = $request->visitor_count;
        }

        // Vehicle
        if ($request->has_vehicle === 'yes') {

            $vehicle = $visit->vehicle ?? new \App\Models\Vehicle();
            $vehicle->vehicle_type = $request->vehicle_type;
            $vehicle->registration_number = $request->registration_number;
            $vehicle->save();

            $visit->vehicle_id = $vehicle->id;

        } else {
            if ($visit->vehicle) {
                $visit->vehicle()->delete();
            }
            $visit->vehicle_id = null;
        }
        /*
        |--------------------------------------------------------------------------
        | PHOTO (base64 → file → photo_id)
        |--------------------------------------------------------------------------
        */
        if ($request->filled('photo')) {
            $photo = \App\Models\Photo::create([
                'file_path' => $request->photo, // store full base64 string
            ]);

            $visit->photo_id = $photo->id;
        }

        if ($visit->qr_id) {
            $qr = Qr::find($visit->qr_id);
            if ($qr) {
                $qr->status = 'confirmed'; 
                $qr->save();
            }
        }

        $visit->save();

        if ($request->filled('official_id')) {

            $official = Official::with('assistant')->find($request->official_id);
    
            if ($official && $official->assistant) {
                $official->assistant->notify(new NewVisitRequest($visit));
            }
        }
        return redirect()->route('visits.today')->with('success', 'Visit updated successfully');
    }
}
