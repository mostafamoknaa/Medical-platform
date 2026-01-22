<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        if ($user->role === 'provider') {
            return response()->json(Order::where('provider_id', $user->provider->id)->with(['user', 'service', 'familyMember'])->get());
        }
        return response()->json($user->orders()->with(['provider.user', 'service', 'familyMember'])->get());
    }

    public function store(Request $request)
    {
        $request->validate([
            'service_id' => 'required|exists:services,id',
            'family_member_id' => 'nullable|exists:family_members,id',
            'scheduled_at' => 'required|date|after:now',
            'address' => 'required|string',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            'notes' => 'nullable|string',
            'payment_method' => 'required|in:cash,wallet,insurance,epayment',
        ]);

        $order = $request->user()->orders()->create($request->all());

        return response()->json([
            'message' => 'Order placed successfully',
            'order' => $order
        ], 201);
    }

    public function updateStatus(Request $request, Order $order)
    {
        $user = $request->user();
        
        // Only the assigned provider or admin can update status
        if ($user->role !== 'admin' && (!$user->provider || $order->provider_id !== $user->provider->id)) {
            // Initial acceptance allows any verified provider to take the order if provider_id is null
            if ($request->status === 'accepted' && $order->provider_id === null && $user->role === 'provider' && $user->provider->verification_status === 'approved') {
                $order->provider_id = $user->provider->id;
            } else {
                return response()->json(['message' => 'Unauthorized'], 403);
            }
        }

        $request->validate([
            'status' => 'required|in:pending,accepted,on_the_way,arrived,completed,cancelled',
        ]);

        $order->status = $request->status;
        $order->save();

        return response()->json([
            'message' => 'Order status updated',
            'order' => $order
        ]);
    }
}
