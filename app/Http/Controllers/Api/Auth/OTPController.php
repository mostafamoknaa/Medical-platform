<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Models\OTPVerification;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class OTPController extends Controller
{
    /**
     * Send OTP to phone number
     */
    public function sendOTP(Request $request)
    {
        $request->validate([
            'phone' => 'required|string|min:10|max:15',
        ]);

        $phone = $request->phone;

        // Rate limiting: Check recent attempts
        $recentAttempts = OTPVerification::where('phone', $phone)
            ->where('created_at', '>=', now()->subMinutes(10))
            ->count();

        if ($recentAttempts >= 3) {
            return response()->json([
                'success' => false,
                'message' => 'Too many OTP requests. Please try again later.',
            ], 429);
        }

        // Generate 6-digit OTP
        $otpCode = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);

        // Store OTP
        $otp = OTPVerification::create([
            'phone' => $phone,
            'otp_code' => $otpCode,
            'expires_at' => now()->addMinutes(5),
            'attempts' => 0,
        ]);

        // TODO: Integration point for SMS/WhatsApp
        // Send OTP via SMS or WhatsApp here
        // Example: SMS::send($phone, "Your OTP code is: $otpCode");

        // For development, return OTP in response (REMOVE IN PRODUCTION)
        return response()->json([
            'success' => true,
            'message' => 'OTP sent successfully',
            'expires_in' => 300, // 5 minutes
            'otp_code' => config('app.debug') ? $otpCode : null, // Only in debug mode
        ]);
    }

    /**
     * Verify OTP and login/register user
     */
    public function verifyOTP(Request $request)
    {
        $request->validate([
            'phone' => 'required|string',
            'otp_code' => 'required|string|size:6',
        ]);

        $phone = $request->phone;
        $otpCode = $request->otp_code;

        // Find the latest OTP for this phone
        $otp = OTPVerification::where('phone', $phone)
            ->where('verified', false)
            ->latest()
            ->first();

        if (!$otp) {
            return response()->json([
                'success' => false,
                'message' => 'No OTP found for this phone number',
            ], 404);
        }

        // Check if expired
        if ($otp->isExpired()) {
            return response()->json([
                'success' => false,
                'message' => 'OTP has expired. Please request a new one.',
            ], 400);
        }

        // Check attempts
        if ($otp->attempts >= 3) {
            return response()->json([
                'success' => false,
                'message' => 'Too many failed attempts. Please request a new OTP.',
            ], 400);
        }

        // Verify OTP code
        if ($otp->otp_code !== $otpCode) {
            $otp->increment('attempts');
            return response()->json([
                'success' => false,
                'message' => 'Invalid OTP code',
                'attempts_remaining' => 3 - $otp->attempts,
            ], 400);
        }

        // Mark OTP as verified
        $otp->update(['verified' => true]);

        // Find or create user
        $user = User::where('phone', $phone)->first();

        if (!$user) {
            // Create new user
            $user = User::create([
                'name' => 'User ' . substr($phone, -4),
                'phone' => $phone,
                'phone_verified_at' => now(),
                'email' => $phone . '@temp.com', // Temporary email
                'password' => Hash::make(Str::random(16)), // Random password
            ]);
        } else {
            // Update phone verification
            $user->update(['phone_verified_at' => now()]);
        }

        // Generate API token
        $token = $user->createToken('mobile-app')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Phone verified successfully',
            'token' => $token,
            'user' => $user,
        ]);
    }

    /**
     * Resend OTP
     */
    public function resendOTP(Request $request)
    {
        $request->validate([
            'phone' => 'required|string',
        ]);

        // Simply call sendOTP again
        return $this->sendOTP($request);
    }
}
