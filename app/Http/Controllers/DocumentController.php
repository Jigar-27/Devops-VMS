<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Services\LogService; // 🔥 Import centralized LogService
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Validation\Rule;

class DocumentController extends Controller
{
    // LIST PAGE
    public function index()
    {
        return view('documents.list');
    }

    // DATATABLE DATA
    public function data()
    {
        $documents = Document::query();

        return DataTables::of($documents)
            ->addColumn('created_at', fn($d) => $d->created_at->format('d M, Y'))
            ->make(true);
    }

    // CREATE FORM
    public function create()
    {
        $this->authorize('create', Document::class);
        return view('documents.create');
    }

    // STORE
    public function store(Request $request)
    {
        $this->authorize('create', Document::class);
        $validator = Validator::make($request->all(), [
            // Fix Unique check to ignore deleted records
            'document_type' => [
                'required', 
                Rule::unique('documents')->whereNull('deleted_at')
            ],
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $document = Document::create([
            'document_type' => $request->document_type,
        ]);

        // 🔥 LOGGING: Created (Medium Priority)
        LogService::log('Created', $document, [
            'document_type' => $document->document_type
        ], 'medium');

        return response()->json([
            'success' => 'Document added successfully',
            'document' => $document
        ]);
    }

    // EDIT FORM
    public function edit($id)
    {
        $documents = Document::findOrFail($id);
        return view('documents.edit', ['documents' => $documents]);
    }

    // UPDATE
    public function update($id, Request $request)
    {
        $document = Document::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'document_type' => [
                'required',
                // Ignore current ID and deleted records
                Rule::unique('documents')->ignore($id)->whereNull('deleted_at')
            ],
        ]);

        if ($validator->fails()) {
            return redirect()->route('documents.edit', $id)
                ->withErrors($validator)
                ->withInput();
        }

        // 1. Capture Old Data
        $oldType = $document->document_type;

        // 2. Perform Update
        $document->update([
            'document_type' => $request->document_type,
        ]);

        // 3. Log Changes (High Priority)
        if ($oldType !== $request->document_type) {
            LogService::log('Updated', $document, [
                'document_type' => ['from' => $oldType, 'to' => $request->document_type]
            ], 'high');
        }

        return redirect()
            ->route('documents.index')
            ->with('success', 'Document edited successfully');
    }

    // DELETE
    public function destroy(Request $request)
    {
        $document = Document::find($request->id);

        if (!$document) {
            return response()->json(['status' => false], 404);
        }

        // 🔥 LOGGING: Deleted (Critical Priority)
        LogService::log('Deleted', $document, [
            'document_type' => $document->document_type
        ], 'critical');

        $document->delete();
        return response()->json(['status' => true]);
    }
}