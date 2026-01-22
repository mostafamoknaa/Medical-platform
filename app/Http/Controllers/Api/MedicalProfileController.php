<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class MedicalProfileController extends Controller
{
    public function update(Request $request)
    {
        $user = $request->user();
        
        $request->validate([
            'id_number' => 'nullable|string',
            'id_expiry_date' => 'nullable|date',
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

        $user->update($request->only([
            'id_number', 'id_expiry_date', 'birth_date', 'gender',
            'insurance_company', 'insurance_policy_number', 'insurance_expiry_date',
            'medical_history', 'address', 'latitude', 'longitude'
        ]));

        return response()->json([
            'message' => 'Profile updated successfully',
            'user' => $user
        ]);
    }
}
