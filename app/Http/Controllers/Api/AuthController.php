<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Provider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'phone' => 'required|string|unique:users',
            'password' => ['required', 'confirmed', Password::defaults()],
            'id_number' => 'nullable|string',
            'id_expiry_date' => 'nullable|date',
            'identity_number' => 'nullable|string',
            'identity_expiry_date' => 'nullable|date',
            'birth_date' => 'nullable|date',
            'gender' => 'nullable|in:male,female,other',
            'insurance_company' => 'nullable|string',
            'insurance_policy_number' => 'nullable|string',
            'insurance_expiry_date' => 'nullable|date',
            'medical_history' => 'nullable|string',
            'address' => 'nullable|string',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $user = User::create([
            'name' => $request->name,
            'phone' => $request->phone,
            'password' => Hash::make($request->password),
            'role' => 'user',
            'id_number' => $request->id_number,
            'id_expiry_date' => $request->id_expiry_date,
            'identity_number' => $request->identity_number,
            'identity_expiry_date' => $request->identity_expiry_date,
            'birth_date' => $request->birth_date,
            'gender' => $request->gender,
            'insurance_company' => $request->insurance_company,
            'insurance_policy_number' => $request->insurance_policy_number,
            'insurance_expiry_date' => $request->insurance_expiry_date,
            'medical_history' => $request->medical_history,
            'address' => $request->address,
            'latitude' => $request->latitude,
            'longitude' => $request->longitude,
        ]);

        // Simulate OTP sending
        return response()->json([
            'message' => 'User registered successfully. Please verify your phone with OTP: 1234',
            'user' => $user,
        ], 201);
    }

    public function registerProvider(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'phone' => 'required|string|unique:users',
            'password' => ['required', 'confirmed', Password::defaults()],
            'provider_type' => 'required|in:individual,center',
            'department_id' => 'required|exists:departments,id',
            'specialty_id' => 'required|exists:specialties,id',
            'license_number' => 'required|string',
            'id_document' => 'required|file|mimes:pdf,jpg,png,jpeg|max:2048',
            'license_document' => 'required|file|mimes:pdf,jpg,png,jpeg|max:2048',
            'insurance_document' => 'nullable|file|mimes:pdf,jpg,png,jpeg|max:2048',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $user = User::create([
            'name' => $request->name,
            'phone' => $request->phone,
            'password' => Hash::make($request->password),
            'role' => 'provider',
        ]);

        $documents = [];
        foreach (['id_document', 'license_document', 'insurance_document'] as $doc) {
            if ($request->hasFile($doc)) {
                $documents[$doc] = $request->file($doc)->store('provider_docs', 'public');
            }
        }

        $user->provider()->create(array_merge([
            'provider_type' => $request->provider_type,
            'department_id' => $request->department_id,
            'specialty_id' => $request->specialty_id,
            'license_number' => $request->license_number,
            'verification_status' => 'pending',
        ], $documents));

        return response()->json([
            'message' => 'Provider registered successfully. Verification pending.',
            'user' => $user->load('provider'),
        ], 201);
    }

    public function login(Request $request)
    {
        $request->validate([
            'phone' => 'required|string',
            'password' => 'required|string',
        ]);

        $user = User::where('phone', $request->phone)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json(['message' => 'Invalid credentials'], 401);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'access_token' => $token,
            'token_type' => 'Bearer',
            'user' => $user->load('provider'),
        ]);
    }

    public function verifyOtp(Request $request)
    {
        $request->validate([
            'phone' => 'required|string',
            'otp' => 'required|string',
        ]);

        if ($request->otp === '1234') {
            $user = User::where('phone', $request->phone)->first();
            if ($user) {
                $user->phone_verified_at = now();
                $user->save();
                return response()->json(['message' => 'Phone verified successfully']);
            }
        }

        return response()->json(['message' => 'Invalid OTP'], 422);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        return response()->json(['message' => 'Logged out']);
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();

        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|string|max:255',
            'phone' => 'sometimes|string|unique:users,phone,' . $user->id,
            'email' => 'sometimes|email|unique:users,email,' . $user->id,
            'id_number' => 'nullable|string',
            'id_expiry_date' => 'nullable|date',
            'identity_number' => 'nullable|string',
            'identity_expiry_date' => 'nullable|date',
            'birth_date' => 'nullable|date',
            'gender' => 'nullable|in:male,female,other',
            'insurance_company' => 'nullable|string',
            'insurance_policy_number' => 'nullable|string',
            'insurance_expiry_date' => 'nullable|date',
            'medical_history' => 'nullable|string',
            'address' => 'nullable|string',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            'fcm_token' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $user->update($request->except(['password', 'role']));

        return response()->json([
            'message' => 'Profile updated successfully',
            'user' => $user->load('provider'),
        ]);
    }
}
