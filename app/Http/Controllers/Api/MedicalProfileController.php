<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;

class MedicalProfileController extends Controller
{
    public function update(Request $request)
    {
        $user = $request->user();

        $request->validate([
            'name' => 'nullable|string|max:255',
            'id_number' => 'nullable|string',
            'id_expiry_date' => 'nullable|date',
            'birth_date' => 'nullable|date',
            'gender' => 'nullable|in:male,female,other,ذكر,انثى',
            'insurance_company' => 'nullable|string',
            'insurance_policy_number' => 'nullable|string',
            'insurance_expiry_date' => 'nullable|date',
            'medical_history' => 'nullable|string',
            'address' => 'nullable|string',
            'city' => 'nullable|string',
            'neighborhood' => 'nullable|string',
            'street' => 'nullable|string',
            'building_no' => 'nullable|string',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            // Provider specific
            'license_number' => 'nullable|string',
            'id_document' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
            'license_document' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
            'insurance_document' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
        ]);

        $profileData = $request->only([
            'name',
            'id_number',
            'id_expiry_date',
            'birth_date',
            'gender',
            'insurance_company',
            'insurance_policy_number',
            'insurance_expiry_date',
            'medical_history',
            'address',
            'city',
            'neighborhood',
            'street',
            'building_no',
            'latitude',
            'longitude'
        ]);

        // Normalize gender if Arabic is sent
        if (isset($profileData['gender'])) {
            if ($profileData['gender'] === 'ذكر')
                $profileData['gender'] = 'male';
            if ($profileData['gender'] === 'انثى')
                $profileData['gender'] = 'female';
        }

        $user->update(array_filter($profileData));

        if ($user->role === 'provider' && $user->provider) {
            $providerData = $request->only(['license_number']);

            if ($request->hasFile('id_document')) {
                $providerData['id_document'] = $request->file('id_document')->store('provider_docs', 'public');
            }
            if ($request->hasFile('license_document')) {
                $providerData['license_document'] = $request->file('license_document')->store('provider_docs', 'public');
            }
            if ($request->hasFile('insurance_document')) {
                $providerData['insurance_document'] = $request->file('insurance_document')->store('provider_docs', 'public');
            }

            $user->provider->update($providerData);
        }

        return response()->json([
            'success' => true,
            'message' => 'Profile updated successfully',
            'user' => $user->load('provider')
        ]);
    }

    public function history(Request $request)
    {
        $user = $request->user();
        $query = Order::where('status', 'completed')
            ->whereNotNull('medical_notes');

        if ($request->has('family_member_id')) {
            $query->where('family_member_id', $request->family_member_id);
        } else {
            $query->where('user_id', $user->id)->whereNull('family_member_id');
        }

        $history = $query->with(['provider.user', 'service'])
            ->latest('completed_at')
            ->get(['id', 'provider_id', 'service_id', 'medical_notes', 'prescriptions', 'completed_at', 'family_member_id']);

        return response()->json($history);
    }
}
