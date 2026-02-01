<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\HealthTip;
use Illuminate\Http\Request;

class HealthTipController extends Controller
{
    public function index(Request $request)
    {
        $query = HealthTip::query();
        if (!$request->user() || !$request->user()->isAdminOrStaff()) {
            $query->where('is_active', true);
        }
        return response()->json($query->latest()->get());
    }

    public function store(Request $request)
    {
        $this->authorizeAdmin();
        $validated = $request->validate([
            'title_ar' => 'required|string|max:255',
            'title_en' => 'required|string|max:255',
            'content_ar' => 'required|string',
            'content_en' => 'required|string',
            'color' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        $tip = HealthTip::create($validated);
        return response()->json($tip, 201);
    }

    public function update(Request $request, HealthTip $healthTip)
    {
        $this->authorizeAdmin();
        $validated = $request->validate([
            'title_ar' => 'sometimes|string|max:255',
            'title_en' => 'sometimes|string|max:255',
            'content_ar' => 'sometimes|string',
            'content_en' => 'sometimes|string',
            'color' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        $healthTip->update($validated);
        return response()->json($healthTip);
    }

    public function destroy(HealthTip $healthTip)
    {
        $this->authorizeAdmin();
        $healthTip->delete();
        return response()->json(['message' => 'Deleted successfully']);
    }

    protected function authorizeAdmin()
    {
        if (!auth()->user()->isAdminOrStaff()) {
            abort(403, 'Unauthorized');
        }
    }
}
