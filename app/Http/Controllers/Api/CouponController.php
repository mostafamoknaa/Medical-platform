<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use Illuminate\Http\Request;

class CouponController extends Controller
{
    /**
     * Validate a coupon code and calculate discount.
     */
    public function validateCode(Request $request)
    {
        $request->validate([
            'code' => 'required|string',
            'amount' => 'required|numeric|min:0', // Total order amount to calculate discount
        ]);

        $coupon = Coupon::where('code', $request->code)
            ->where('is_active', true)
            ->where(function ($query) {
                $query->whereNull('starts_at')->orWhere('starts_at', '<=', now());
            })
            ->where(function ($query) {
                $query->whereNull('expires_at')->orWhere('expires_at', '>=', now());
            })
            ->first();

        if (!$coupon) {
            return response()->json([
                'valid' => false,
                'message' => 'Invalid or expired coupon code'
            ], 404);
        }

        $discount = 0;
        if ($coupon->type === 'percentage') {
            $discount = ($request->amount * $coupon->value) / 100;
        } else {
            $discount = min($request->amount, $coupon->value);
        }

        return response()->json([
            'valid' => true,
            'code' => $coupon->code,
            'discount' => (float) $discount,
            'final_amount' => (float) ($request->amount - $discount),
            'message' => 'Coupon applied successfully'
        ]);
    }
}
