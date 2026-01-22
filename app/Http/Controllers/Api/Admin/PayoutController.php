<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\PayoutRequest;
use Illuminate\Http\Request;

class PayoutController extends Controller
{
    public function index()
    {
        return response()->json(PayoutRequest::with('provider.user')->latest()->get());
    }

    public function updateStatus(Request $request, PayoutRequest $payoutRequest)
    {
        $validated = $request->validate([
            'status' => 'required|in:approved,rejected',
            'admin_notes' => 'nullable|string',
        ]);

        $payoutRequest->update($validated);
        return response()->json($payoutRequest);
    }
}
