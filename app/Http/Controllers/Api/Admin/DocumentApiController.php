<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Services\LogService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Spatie\Activitylog\Models\Activity;

class DocumentApiController extends Controller
{
    public function index(Request $request)
    {
        $perPage = min(max((int) $request->integer('per_page', 10), 1), 100);
        $search = trim((string) $request->query('search', ''));

        $query = Document::query()->latest('id');

        if ($search !== '') {
            $query->where('document_type', 'like', '%' . $search . '%');
        }

        $documents = $query->paginate($perPage);

        return response()->json([
            'status' => true,
            'data' => $documents->getCollection()->map(function (Document $document) {
                return [
                    'id' => $document->id,
                    'document_type' => $document->document_type,
                    'created_at' => optional($document->created_at)->toISOString(),
                ];
            })->values(),
            'meta' => [
                'current_page' => $documents->currentPage(),
                'last_page' => $documents->lastPage(),
                'per_page' => $documents->perPage(),
                'total' => $documents->total(),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'document_type' => [
                'required',
                Rule::unique('documents', 'document_type')->whereNull('deleted_at'),
            ],
        ]);

        $document = Document::create([
            'document_type' => $validated['document_type'],
        ]);

        LogService::log('Created', $document, [
            'document_type' => $document->document_type,
        ], 'medium');

        return response()->json([
            'status' => true,
            'message' => 'Document added successfully.',
            'data' => [
                'id' => $document->id,
                'document_type' => $document->document_type,
                'created_at' => optional($document->created_at)->toISOString(),
            ],
        ]);
    }

    public function update(Request $request, int $id)
    {
        $document = Document::findOrFail($id);

        $validated = $request->validate([
            'document_type' => [
                'required',
                Rule::unique('documents', 'document_type')->ignore($id)->whereNull('deleted_at'),
            ],
        ]);

        $oldType = $document->document_type;

        $document->update([
            'document_type' => $validated['document_type'],
        ]);

        if ($oldType !== $validated['document_type']) {
            LogService::log('Updated', $document, [
                'document_type' => ['from' => $oldType, 'to' => $validated['document_type']],
            ], 'high');
        }

        return response()->json([
            'status' => true,
            'message' => 'Document updated successfully.',
            'data' => [
                'id' => $document->id,
                'document_type' => $document->document_type,
                'created_at' => optional($document->created_at)->toISOString(),
            ],
        ]);
    }

    public function destroy(int $id)
    {
        $document = Document::findOrFail($id);

        LogService::log('Deleted', $document, [
            'document_type' => $document->document_type,
        ], 'critical');

        $document->delete();

        return response()->json([
            'status' => true,
            'message' => 'Document deleted successfully.',
        ]);
    }

    public function logs(Request $request, int $id)
    {
        $perPage = min(max((int) $request->integer('per_page', 20), 1), 100);
        Document::withTrashed()->findOrFail($id);

        $logs = Activity::query()
            ->where('subject_type', Document::class)
            ->where('subject_id', $id)
            ->with('causer')
            ->latest()
            ->paginate($perPage);

        return response()->json([
            'status' => true,
            'data' => $logs->getCollection()->map(function (Activity $log) use ($request) {
                return [
                    'id' => $log->id,
                    'action' => Str::title(Str::afterLast((string) $log->description, ' ')),
                    'description' => $log->description,
                    'details' => $this->formatLogDetails($log),
                    'actor_name' => $this->resolveActorName($log, $request->user()),
                    'created_at' => optional($log->created_at)->toISOString(),
                ];
            })->values(),
            'meta' => [
                'current_page' => $logs->currentPage(),
                'last_page' => $logs->lastPage(),
                'per_page' => $logs->perPage(),
                'total' => $logs->total(),
            ],
        ]);
    }

    private function formatLogDetails(Activity $log): string
    {
        $properties = $log->properties ? $log->properties->toArray() : [];

        if (isset($properties['document_type']['from'], $properties['document_type']['to'])) {
            return sprintf(
                "Document type changed from '%s' to '%s'",
                $properties['document_type']['from'],
                $properties['document_type']['to']
            );
        }

        if (isset($properties['document_type']) && is_string($properties['document_type'])) {
            return 'Document Type: ' . $properties['document_type'];
        }

        if (isset($properties['attributes']['document_type']) && is_string($properties['attributes']['document_type'])) {
            return 'Document Type: ' . $properties['attributes']['document_type'];
        }

        return (string) $log->description;
    }

    private function resolveActorName(Activity $log, $requestUser): string
    {
        if ($log->causer && !empty($log->causer->name)) {
            return (string) $log->causer->name;
        }

        $roleName = null;
        if ($requestUser && method_exists($requestUser, 'getRoleNames')) {
            $roleName = $requestUser->getRoleNames()->first();
        }

        if (!$roleName && $requestUser && method_exists($requestUser, 'role')) {
            $roleName = optional($requestUser->role)->name;
        }

        $baseRole = $roleName ? Str::upper(str_replace('_', ' ', (string) $roleName)) : 'SUPER ADMIN';

        return $baseRole . ' / Mobile App';
    }
}
