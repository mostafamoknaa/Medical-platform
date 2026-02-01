<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FamilyMember;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class FamilyMemberController extends Controller
{
    /**
     * List all family members for the authenticated user.
     */
    public function index(Request $request)
    {
        $familyMembers = $request->user()->familyMembers;
        return response()->json($familyMembers);
    }

    /**
     * Add a new family member.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'relationship' => 'required|string|max:100',
            'birth_date' => 'required|date',
            'gender' => 'required|in:male,female,other',
            'medical_history' => 'nullable|string',
            'id_number' => 'nullable|string',
            'id_expiry_date' => 'nullable|date',
            'insurance_company' => 'nullable|string',
            'insurance_policy_number' => 'nullable|string',
            'insurance_expiry_date' => 'nullable|date',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $familyMember = $request->user()->familyMembers()->create($request->all());

        return response()->json([
            'success' => true,
            'message' => 'Family member added successfully',
            'family_member' => $familyMember
        ], 201);
    }

    /**
     * Show a specific family member.
     */
    public function show(Request $request, $id)
    {
        $familyMember = $request->user()->familyMembers()->find($id);

        if (!$familyMember) {
            return response()->json(['message' => 'Family member not found'], 404);
        }

        return response()->json($familyMember);
    }

    /**
     * Update a family member.
     */
    public function update(Request $request, $id)
    {
        $familyMember = $request->user()->familyMembers()->find($id);

        if (!$familyMember) {
            return response()->json(['message' => 'Family member not found'], 404);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|string|max:255',
            'phone' => 'nullable|string|max:20',
            'relationship' => 'sometimes|string|max:100',
            'birth_date' => 'sometimes|date',
            'gender' => 'sometimes|in:male,female,other',
            'medical_history' => 'nullable|string',
            'id_number' => 'nullable|string',
            'id_expiry_date' => 'nullable|date',
            'insurance_company' => 'nullable|string',
            'insurance_policy_number' => 'nullable|string',
            'insurance_expiry_date' => 'nullable|date',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $familyMember->update($request->all());

        return response()->json([
            'success' => true,
            'message' => 'Family member updated successfully',
            'family_member' => $familyMember
        ]);
    }

    /**
     * Remove a family member.
     */
    public function destroy(Request $request, $id)
    {
        $familyMember = $request->user()->familyMembers()->find($id);

        if (!$familyMember) {
            return response()->json(['message' => 'Family member not found'], 404);
        }

        $familyMember->delete();

        return response()->json([
            'success' => true,
            'message' => 'Family member deleted successfully'
        ]);
    }
}
