<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Models\Provider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ReviewController extends Controller
{
    /**
     * List reviews for a provider.
     */
    public function index(Request $request, Provider $provider)
    {
        $reviews = $provider->reviews()->with('user:id,name')->latest()->paginate(20);
        return response()->json([
            'average_rating' => $provider->averageRating(),
            'total_reviews' => $provider->reviews()->count(),
            'reviews' => $reviews
        ]);
    }

    /**
     * Submit a review for a provider.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'provider_id' => 'required|exists:providers,id',
            'order_id' => 'nullable|exists:orders,id',
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Check if user has already reviewed this provider for this order (optional)
        if ($request->order_id) {
            $existing = Review::where('user_id', $request->user()->id)
                ->where('order_id', $request->order_id)
                ->first();
            if ($existing) {
                return response()->json(['message' => 'You have already reviewed this service'], 400);
            }
        }

        $review = $request->user()->reviews()->create($request->all());

        return response()->json([
            'success' => true,
            'message' => 'Review submitted successfully',
            'review' => $review
        ], 211);
    }
}
