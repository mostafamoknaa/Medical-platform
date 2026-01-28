<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\UserDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class UserDocumentController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $documents = UserDocument::where('user_id', $user->id)->latest()->get()->map(function ($doc) {
            return [
                'id' => $doc->id,
                'document_type' => $doc->document_type,
                'file_name' => $doc->file_name,
                'file_url' => $doc->file_url,
                'file_size' => $doc->file_size,
                'uploaded_at' => $doc->uploaded_at->format('Y-m-d H:i'),
            ];
        });
        return response()->json(['success' => true, 'documents' => $documents]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:jpg,jpeg,png,pdf|max:5120',
            'document_type' => 'required|in:identity,insurance,medical_report,prescription,other',
        ]);

        $user = $request->user();
        $file = $request->file('file');
        $filename = Str::uuid() . '.' . $file->getClientOriginalExtension();
        $path = $file->storeAs("users/{$user->id}/{$request->document_type}", $filename, 'public');

        $document = UserDocument::create([
            'user_id' => $user->id,
            'document_type' => $request->document_type,
            'file_name' => $file->getClientOriginalName(),
            'file_path' => $path,
            'file_size' => $file->getSize(),
            'mime_type' => $file->getMimeType(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Document uploaded successfully',
            'document' => [
                'id' => $document->id,
                'document_type' => $document->document_type,
                'file_name' => $document->file_name,
                'file_url' => $document->file_url,
                'uploaded_at' => $document->uploaded_at->format('Y-m-d H:i'),
            ],
        ], 201);
    }

    public function show(Request $request, $id)
    {
        $user = $request->user();
        $document = UserDocument::where('id', $id)->where('user_id', $user->id)->firstOrFail();
        return response()->json([
            'success' => true,
            'document' => [
                'id' => $document->id,
                'document_type' => $document->document_type,
                'file_name' => $document->file_name,
                'file_url' => $document->file_url,
                'file_size' => $document->file_size,
                'mime_type' => $document->mime_type,
                'uploaded_at' => $document->uploaded_at->format('Y-m-d H:i'),
            ],
        ]);
    }

    public function destroy(Request $request, $id)
    {
        $user = $request->user();
        $document = UserDocument::where('id', $id)->where('user_id', $user->id)->firstOrFail();

        if (Storage::disk('public')->exists($document->file_path)) {
            Storage::disk('public')->delete($document->file_path);
        }

        $document->delete();
        return response()->json(['success' => true, 'message' => 'Document deleted successfully']);
    }
}
