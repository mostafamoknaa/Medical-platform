<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Provider;
use App\Models\Order;
use App\Models\Department;
use Illuminate\Http\Request;

class AdminDashboardController extends Controller
{
    public function stats()
    {
        return response()->json([
            'total_users' => User::count(),
            'total_providers' => Provider::count(),
            'pending_verifications' => Provider::where('verification_status', 'pending')->count(),
            'total_orders' => Order::count(),
            'pending_payouts' => \App\Models\PayoutRequest::where('status', 'pending')->count(),
            'active_coupons' => \App\Models\Coupon::where('is_active', true)->count(),
            'revenue' => Order::where('status', 'completed')->sum('id'), // Sum of IDs as placeholder for price
        ]);
    }

    public function users()
    {
        return response()->json(User::with(['provider', 'familyMembers'])->latest()->get());
    }

    public function providers()
    {
        return response()->json(Provider::with('user')->latest()->get());
    }

    public function verifyProvider(Request $request, Provider $provider)
    {
        $request->validate([
            'status' => 'required|in:approved,rejected',
        ]);

        $provider->verification_status = $request->status;
        $provider->save();

        return response()->json(['message' => "Provider {$request->status} successfully"]);
    }

    public function manageDepartments(Request $request)
    {
        // Simple CRUD implementation for demo
        if ($request->isMethod('post')) {
            $request->validate(['name' => 'required|string']);
            $dept = Department::create($request->all());
            return response()->json($dept, 201);
        }
        return response()->json(Department::all());
    }
    public function updateDepartment(Request $request, Department $department)
    {
        $request->validate([
            'name' => 'required|string',
            'name_ar' => 'required|string',
            'name_en' => 'required|string',
        ]);
        $department->update($request->only(['name', 'name_ar', 'name_en']));
        return response()->json($department);
    }

    public function deleteDepartment(Department $department)
    {
        $department->delete();
        return response()->json(['message' => 'Department deleted']);
    }

    // Specialty Management
    public function manageSpecialties(Request $request)
    {
        if ($request->isMethod('post')) {
            $request->validate([
                'name' => 'required|string',
                'name_ar' => 'required|string',
                'name_en' => 'required|string',
                'department_id' => 'required|exists:departments,id'
            ]);
            $specialty = \App\Models\Specialty::create($request->all());
            return response()->json($specialty, 201);
        }
        return response()->json(\App\Models\Specialty::with('department')->latest()->get());
    }

    public function updateSpecialty(Request $request, \App\Models\Specialty $specialty)
    {
        $request->validate([
            'name' => 'required|string',
            'name_ar' => 'required|string',
            'name_en' => 'required|string',
            'department_id' => 'required|exists:departments,id'
        ]);
        $specialty->update($request->only(['name', 'name_ar', 'name_en', 'department_id']));
        return response()->json($specialty);
    }

    public function deleteSpecialty(\App\Models\Specialty $specialty)
    {
        $specialty->delete();
        return response()->json(['message' => 'Specialty deleted']);
    }

    public function updateUser(Request $request, User $user)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|unique:users,phone,' . $user->id,
            'role' => 'required|in:user,provider,employee,accountant,admin',
        ]);

        $user->update($request->only(['name', 'phone', 'role']));
        
        if ($request->filled('password')) {
            $user->password = \Illuminate\Support\Facades\Hash::make($request->password);
            $user->save();
        }

        return response()->json($user);
    }

    public function deleteUser(User $user)
    {
        if ($user->role === 'admin' && User::where('role', 'admin')->count() <= 1) {
            return response()->json(['message' => 'Cannot delete last admin'], 422);
        }
        $user->delete();
        return response()->json(['message' => 'User deleted']);
    }
}
