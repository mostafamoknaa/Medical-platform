<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class ProviderController extends Controller
{
    /**
     * Update the provider's current location for real-time tracking.
     */
    public function updateLocation(Request $request)
    {
        $user = $request->user();
        if ($user->role !== 'provider' || !$user->provider) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
        ]);

        $user->update([
            'latitude' => $request->latitude,
            'longitude' => $request->longitude,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Location updated successfully'
        ]);
    }

    /**
     * Get a summary of provider's activity (Dashboard stats).
     */
    public function dashboard(Request $request)
    {
        $user = $request->user();
        if ($user->role !== 'provider' || !$user->provider) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $providerId = $user->provider->id;

        return response()->json([
            'pending_orders' => \App\Models\Order::where('provider_id', $providerId)->where('status', 'pending')->count(),
            'active_orders' => \App\Models\Order::where('provider_id', $providerId)->whereIn('status', ['accepted', 'on_the_way', 'arrived'])->count(),
            'completed_orders' => \App\Models\Order::where('provider_id', $providerId)->where('status', 'completed')->count(),
            'wallet_balance' => (float) $user->provider->wallet_balance,
            'average_rating' => (float) $user->provider->averageRating(),
        ]);
    }
}
