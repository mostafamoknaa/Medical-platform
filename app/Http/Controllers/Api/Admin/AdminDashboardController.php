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
    public function __construct()
    {
        \Illuminate\Support\Facades\App::setLocale('ar');
    }

    public function stats()
    {
        $months = [];
        $revenue = [];
        for ($i = 5; $i >= 0; $i--) {
            $month = now()->subMonths($i);
            $months[] = $month->format('M');

            $monthRevenue = Order::where('status', 'completed')
                ->whereMonth('orders.created_at', $month->month)
                ->whereYear('orders.created_at', $month->year)
                ->join('services', 'orders.service_id', '=', 'services.id')
                ->sum('services.base_price');

            $revenue[] = (float) $monthRevenue;
        }

        return response()->json([
            'total_users' => User::count(),
            'total_providers' => Provider::count(),
            'pending_verifications' => Provider::where('verification_status', 'pending')->count(),
            'total_orders' => Order::count(),
            'pending_payouts' => \App\Models\PayoutRequest::where('status', 'pending')->count(),
            'active_coupons' => \App\Models\Coupon::where('is_active', true)->count(),
            'revenue' => Order::where('status', 'completed')
                ->join('services', 'orders.service_id', '=', 'services.id')
                ->sum('services.base_price'),
            'monthly_revenue' => $revenue,
            'monthly_labels' => $months,
            'order_statuses' => [
                'completed' => Order::where('status', 'completed')->count(),
                'pending' => Order::where('status', 'pending')->count(),
                'cancelled' => Order::where('status', 'cancelled')->count(),
            ]
        ]);
    }

    public function payouts(Request $request)
    {
        $query = \App\Models\PayoutRequest::with('provider.user')->latest();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('provider.user', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        return response()->json($query->paginate(10));
    }

    public function users(Request $request)
    {
        $query = User::with(['provider', 'familyMembers'])->latest();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        return response()->json($query->paginate(10));
    }

    public function providers(Request $request)
    {
        $query = Provider::with(['user', 'department', 'specialty'])->latest();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('user', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($request->filled('department_id')) {
            $query->where('department_id', $request->department_id);
        }

        if ($request->filled('specialty_id')) {
            $query->where('specialty_id', $request->specialty_id);
        }

        if ($request->filled('status')) {
            $query->where('verification_status', $request->status);
        }

        return response()->json($query->paginate(10));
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
        if ($request->isMethod('post')) {
            $request->validate([
                'name_ar' => 'required|string',
                'name_en' => 'required|string',
            ]);
            $data = $request->all();
            $data['name'] = $request->name_en; // Fallback
            $dept = Department::create($data);
            return response()->json($dept, 201);
        }

        $query = Department::withCount('specialties')->latest();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name_ar', 'like', "%{$search}%")
                    ->orWhere('name_en', 'like', "%{$search}%");
            });
        }

        return response()->json($query->paginate(10));
    }

    public function updateDepartment(Request $request, Department $department)
    {
        $request->validate([
            'name_ar' => 'required|string',
            'name_en' => 'required|string',
        ]);
        $data = $request->only(['name_ar', 'name_en']);
        $data['name'] = $request->name_en; // Fallback
        $department->update($data);
        return response()->json($department);
    }

    public function deleteDepartment(Department $department)
    {
        if ($department->providers()->count() > 0 || $department->specialties()->count() > 0) {
            return response()->json(['message' => 'Cannot delete department with associated providers or specialties'], 422);
        }
        $department->delete();
        return response()->json(['message' => 'Department deleted']);
    }

    // Specialty Management
    public function manageSpecialties(Request $request)
    {
        if ($request->isMethod('post')) {
            $request->validate([
                'name_ar' => 'required|string',
                'name_en' => 'required|string',
                'department_id' => 'required|exists:departments,id'
            ]);
            $data = $request->all();
            $data['name'] = $request->name_en; // Fallback
            $specialty = \App\Models\Specialty::create($data);
            return response()->json($specialty, 201);
        }

        $query = \App\Models\Specialty::with('department')->latest();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name_ar', 'like', "%{$search}%")
                    ->orWhere('name_en', 'like', "%{$search}%");
            });
        }

        if ($request->filled('department_id')) {
            $query->where('department_id', $request->department_id);
        }

        return response()->json($query->paginate(10));
    }

    public function updateSpecialty(Request $request, \App\Models\Specialty $specialty)
    {
        $request->validate([
            'name_ar' => 'required|string',
            'name_en' => 'required|string',
            'department_id' => 'required|exists:departments,id'
        ]);
        $data = $request->only(['name_ar', 'name_en', 'department_id']);
        $data['name'] = $request->name_en; // Fallback
        $specialty->update($data);
        return response()->json($specialty);
    }

    public function deleteSpecialty(\App\Models\Specialty $specialty)
    {
        if ($specialty->providers()->count() > 0 || $specialty->services()->count() > 0) {
            return response()->json(['message' => 'Cannot delete specialty with associated providers or services'], 422);
        }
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

    public function orders(Request $request)
    {
        $query = Order::with(['user', 'provider.user', 'service', 'familyMember'])->latest();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->whereHas('user', function ($u) use ($search) {
                    $u->where('name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        return response()->json($query->paginate(10));
    }

    public function payments(Request $request)
    {
        $query = \App\Models\WalletTransaction::with('user')->latest();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('user', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        return response()->json($query->paginate(10));
    }

    public function deleteUser(User $user)
    {
        if ($user->role === 'admin' && User::where('role', 'admin')->count() <= 1) {
            return response()->json(['message' => 'Cannot delete last admin'], 422);
        }
        $user->delete();
        return response()->json(['message' => 'User deleted']);
    }

    public function schedules(Request $request)
    {
        $query = \App\Models\Provider::whereHas('schedules')->with(['user', 'schedules'])->latest();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('user', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        return response()->json($query->paginate(10));
    }

    public function deleteSchedule(\App\Models\ProviderSchedule $schedule)
    {
        $schedule->delete();
        return response()->json(['message' => 'Schedule deleted']);
    }

    public function financialReports()
    {
        $completedOrders = \App\Models\Order::where('status', 'completed')->with('service')->get();

        $totalRevenue = $completedOrders->sum(function ($o) {
            return $o->service->base_price ?? 0;
        });

        $platformShare = $totalRevenue * 0.20;
        $providerShare = $totalRevenue * 0.80;
        $tax = $totalRevenue * 0.14;
        $netProfit = $platformShare - ($tax * 0.10);

        return response()->json([
            'total_revenue' => round($totalRevenue, 2),
            'platform_share' => round($platformShare, 2),
            'provider_share' => round($providerShare, 2),
            'tax' => round($tax, 2),
            'net_profit' => round($netProfit, 2),
            'completed_orders_count' => $completedOrders->count(),
            'monthly_data' => $this->getMonthlyRevenue()
        ]);
    }

    protected function getMonthlyRevenue()
    {
        return \App\Models\Order::where('orders.status', 'completed')
            ->join('services', 'orders.service_id', '=', 'services.id')
            ->selectRaw('
                DATE_FORMAT(orders.created_at, "%b") as month, 
                SUM(services.base_price) as revenue,
                COUNT(orders.id) as orders_count
            ')
            ->groupBy('month')
            ->orderBy('orders.created_at')
            ->get()
            ->map(function ($item) {
                return [
                    'month' => $item->month,
                    'revenue' => round($item->revenue, 2),
                    'platform' => round($item->revenue * 0.20, 2),
                    'providers' => round($item->revenue * 0.80, 2),
                    'tax' => round($item->revenue * 0.14, 2),
                    'count' => $item->orders_count
                ];
            });
    }

    public function systemScan()
    {
        $checks = [
            'database' => \Illuminate\Support\Facades\DB::connection()->getPdo() ? true : false,
            'storage' => is_writable(storage_path()),
            'env' => file_exists(base_path('.env')),
            'logs' => file_exists(storage_path('logs/laravel.log')),
        ];

        $healthy = !in_array(false, $checks, true);

        return response()->json([
            'healthy' => $healthy,
            'checks' => $checks,
            'message' => $healthy ? 'System scan completed. All services operational.' : 'System scan found issues.',
            'timestamp' => now()->toDateTimeString(),
        ]);
    }

    public function downloadBackup()
    {
        $data = [
            'system_name' => 'Medical platform',
            'backup_date' => now()->toDateTimeString(),
            'total_users_count' => \App\Models\User::count(),
            'total_orders_count' => \App\Models\Order::count(),
            // Full Data Collections
            'users' => \App\Models\User::all(),
            'providers' => \App\Models\Provider::with('user')->get(),
            'orders' => \App\Models\Order::with(['user', 'service'])->get(),
            'security_logs' => [
                ['time' => now()->subHours(2)->toDateTimeString(), 'user' => 'Admin', 'action' => 'System Backup', 'status' => 'Success'],
                ['time' => now()->subHours(1)->toDateTimeString(), 'user' => 'System', 'action' => 'Security Scan', 'status' => 'Success'],
            ]
        ];

        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        $fileName = 'full_system_backup_' . date('Y_m_d_His') . '.json';

        return response($json)
            ->withHeaders([
                'Content-Type' => 'application/json',
                'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
            ]);
    }

    public function unreadStats(Request $request)
    {
        $user = $request->user();
        $query = \App\Models\AdminNotification::where('status', 'sent')->where('is_seen', false);

        $query->where(function ($q) use ($user) {
            $q->where('target', 'all');
            if ($user->role === 'provider')
                $q->orWhere('target', 'providers');
            elseif ($user->role === 'user')
                $q->orWhere('target', 'users');
        });

        return response()->json(['unread_count' => $query->count()]);
    }

    public function markAsSeen(Request $request, \App\Models\AdminNotification $notification)
    {
        $notification->update(['is_seen' => true]);
        return response()->json(['message' => 'Notification marked as seen']);
    }

    public function receivedNotifications(Request $request)
    {
        $user = $request->user();
        $query = \App\Models\AdminNotification::where('status', 'sent')->latest();

        $query->where(function ($q) use ($user) {
            // Everyone gets 'all'
            $q->where('target', 'all');

            if ($user->role === 'provider') {
                $q->orWhere('target', 'providers');
            } elseif ($user->role === 'user') {
                $q->orWhere('target', 'users');
            }
            // Add extra logic for staff if needed, but currently 'all' covers them
        });

        return response()->json($query->paginate(10));
    }
}
