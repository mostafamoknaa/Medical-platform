<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class WalletController extends Controller
{
    /**
     * Get the current balance of the authenticated user.
     */
    public function balance(Request $request)
    {
        $user = $request->user();

        // If the user has a provider profile, they might have a wallet_balance field there
        // Otherwise we can sum transactions or check a balance field on users table if exists.
        // Looking at migrations, providers has wallet_balance. Users might just sum transactions.

        $balance = 0;
        if ($user->role === 'provider' && $user->provider) {
            $balance = $user->provider->wallet_balance;
        } else {
            // Sum transactions for regular users
            $balance = $user->walletTransactions()
                ->where('status', 'completed')
                ->sum(\Illuminate\Support\Facades\DB::raw("CASE WHEN type IN ('deposit', 'refund') THEN amount ELSE -amount END"));
        }

        return response()->json([
            'balance' => (float) $balance,
            'currency' => 'SAR' // Default currency
        ]);
    }

    /**
     * List wallet transactions.
     */
    public function transactions(Request $request)
    {
        $transactions = $request->user()->walletTransactions()
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return response()->json($transactions);
    }

    /**
     * Get detailed financial stats for providers.
     */
    public function providerStats(Request $request)
    {
        $user = $request->user();
        if ($user->role !== 'provider' || !$user->provider) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $providerId = $user->provider->id;

        // Sum of all completed orders for this provider
        $totalIncome = \App\Models\Order::where('provider_id', $providerId)
            ->where('status', 'completed')
            ->join('services', 'orders.service_id', '=', 'services.id')
            ->sum('services.price');

        // Example calculations (should be based on actual business logic)
        $appSharePercent = 10; // 10%
        $taxPercent = 15; // 15% VAT

        $appShare = ($totalIncome * $appSharePercent) / 100;
        $taxes = ($totalIncome * $taxPercent) / 100;
        $netProfit = $totalIncome - $appShare - $taxes;

        return response()->json([
            'total_income' => (float) $totalIncome,
            'app_share' => (float) $appShare,
            'taxes' => (float) $taxes,
            'net_profit' => (float) $netProfit,
            'currency' => 'SAR'
        ]);
    }

    /**
     * List payout requests for providers.
     */
    public function payouts(Request $request)
    {
        $user = $request->user();
        if ($user->role !== 'provider' || !$user->provider) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $payouts = \App\Models\PayoutRequest::where('provider_id', $user->provider->id)
            ->latest()
            ->paginate(20);

        return response()->json($payouts);
    }
}
