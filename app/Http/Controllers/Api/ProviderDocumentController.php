<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ProviderDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProviderDocumentController extends Controller
{
    public function index(Request $request)
    {
        $provider = $request->user()->provider;
        if (!$provider) {
            return response()->json(['success' => false, 'message' => 'Provider not found'], 404);
        }

        $documents = ProviderDocument::where('provider_id', $provider->id)->latest()->get()->map(function ($doc) {
            return [
                'id' => $doc->id,
                'document_type' => $doc->document_type,
                'file_name' => $doc->file_name,
                'file_url' => $doc->file_url,
                'file_size' => $doc->file_size,
                'verification_status' => $doc->verification_status,
                'rejection_reason' => $doc->rejection_reason,
                'uploaded_at' => $doc->uploaded_at->format('Y-m-d H:i'),
            ];
        });
        return response()->json(['success' => true, 'documents' => $documents]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:jpg,jpeg,png,pdf|max:5120',
            'document_type' => 'required|in:license,certificate,identity,commercial_register,other',
        ]);

        $provider = $request->user()->provider;
        if (!$provider) {
            return response()->json(['success' => false, 'message' => 'Provider not found'], 404);
        }

        $file = $request->file('file');
        $filename = Str::uuid() . '.' . $file->getClientOriginalExtension();
        $path = $file->storeAs("providers/{$provider->id}/{$request->document_type}", $filename, 'public');

        $document = ProviderDocument::create([
            'provider_id' => $provider->id,
            'document_type' => $request->document_type,
            'file_name' => $file->getClientOriginalName(),
            'file_path' => $path,
            'file_size' => $file->getSize(),
            'mime_type' => $file->getMimeType(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Document uploaded successfully. Pending verification.',
            'document' => [
                'id' => $document->id,
                'document_type' => $document->document_type,
                'file_name' => $document->file_name,
                'file_url' => $document->file_url,
                'verification_status' => $document->verification_status,
                'uploaded_at' => $document->uploaded_at->format('Y-m-d H:i'),
            ],
        ], 201);
    }

    public function show(Request $request, $id)
    {
        $provider = $request->user()->provider;
        if (!$provider) {
            return response()->json(['success' => false, 'message' => 'Provider not found'], 404);
        }

        $document = ProviderDocument::where('id', $id)->where('provider_id', $provider->id)->firstOrFail();
        return response()->json([
            'success' => true,
            'document' => [
                'id' => $document->id,
                'document_type' => $document->document_type,
                'file_name' => $document->file_name,
                'file_url' => $document->file_url,
                'file_size' => $document->file_size,
                'mime_type' => $document->mime_type,
                'verification_status' => $document->verification_status,
                'rejection_reason' => $document->rejection_reason,
                'uploaded_at' => $document->uploaded_at->format('Y-m-d H:i'),
            ],
        ]);
    }

    public function destroy(Request $request, $id)
    {
        $provider = $request->user()->provider;
        if (!$provider) {
            return response()->json(['success' => false, 'message' => 'Provider not found'], 404);
        }

        $document = ProviderDocument::where('id', $id)->where('provider_id', $provider->id)->firstOrFail();

        if (Storage::disk('public')->exists($document->file_path)) {
            Storage::disk('public')->delete($document->file_path);
        }

        $document->delete();
        return response()->json(['success' => true, 'message' => 'Document deleted successfully']);
    }
}
