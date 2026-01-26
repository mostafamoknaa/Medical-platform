<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FamilyMember;
use Illuminate\Http\Request;

class FamilyMemberController extends Controller
{
    public function index(Request $request)
    {
        return response()->json($request->user()->familyMembers);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string',
            'relationship' => 'required|string',
            'birth_date' => 'required|date',
            'gender' => 'required|in:male,female,other',
            'medical_history' => 'nullable|string',
            'id_number' => 'nullable|string',
            'id_expiry_date' => 'nullable|date',
            'insurance_company' => 'nullable|string',
            'insurance_policy_number' => 'nullable|string',
            'insurance_expiry_date' => 'nullable|date',
        ]);

        $member = $request->user()->familyMembers()->create($request->all());

        return response()->json([
            'message' => 'Family member added successfully',
            'family_member' => $member
        ], 201);
    }

    public function destroy(Request $request, FamilyMember $familyMember)
    {
        if ($familyMember->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $familyMember->delete();
        return response()->json(['message' => 'Family member deleted']);
    }
}
