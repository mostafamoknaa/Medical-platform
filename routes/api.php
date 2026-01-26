<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\Admin\AdminDashboardController;
use App\Http\Controllers\Api\Admin\CouponController;
use App\Http\Controllers\Api\Admin\PayoutController;
use App\Http\Controllers\Api\Admin\ContentController;
use App\Http\Controllers\Api\Admin\NotificationController;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/register-provider', [AuthController::class, 'registerProvider']);
Route::post('/login', [AuthController::class, 'login']);
Route::post('/verify-otp', [AuthController::class, 'verifyOtp']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', function (Request $request) {
        return $request->user()->load(['provider', 'familyMembers']);
    });
    Route::post('/logout', [AuthController::class, 'logout']);

    // Services
    Route::get('/departments', [\App\Http\Controllers\Api\DepartmentController::class, 'index']);
    Route::get('/specialties', [\App\Http\Controllers\Api\ServiceController::class, 'specialties']);
    Route::get('/services', [\App\Http\Controllers\Api\ServiceController::class, 'index']);

    // Schedules (Providers)
    Route::get('/schedules', [\App\Http\Controllers\Api\ScheduleController::class, 'index']);
    Route::post('/schedules', [\App\Http\Controllers\Api\ScheduleController::class, 'store']);
    Route::delete('/schedules/{providerSchedule}', [\App\Http\Controllers\Api\ScheduleController::class, 'destroy']);

    // Orders
    Route::get('/orders', [\App\Http\Controllers\Api\OrderController::class, 'index']);
    Route::post('/orders', [\App\Http\Controllers\Api\OrderController::class, 'store']);
    Route::post('/orders/{order}/status', [\App\Http\Controllers\Api\OrderController::class, 'updateStatus']);

    // Admin Dashboard (Multi-Role)
    Route::prefix('admin')->middleware('role:admin,employee,accountant')->group(function () {
        Route::get('/stats', [AdminDashboardController::class, 'stats']);
        Route::get('/users', [AdminDashboardController::class, 'users']);
        Route::put('/users/{user}', [AdminDashboardController::class, 'updateUser']);
        Route::delete('/users/{user}', [AdminDashboardController::class, 'deleteUser']);

        Route::get('/orders', [AdminDashboardController::class, 'orders']);
        Route::get('/payments', [AdminDashboardController::class, 'payments']);
        Route::get('/financial-reports', [AdminDashboardController::class, 'financialReports']);
        Route::get('/system-scan', [AdminDashboardController::class, 'systemScan']);
        Route::get('/download-backup', [AdminDashboardController::class, 'downloadBackup']);

        Route::get('/providers', [AdminDashboardController::class, 'providers']);
        Route::post('/providers/{provider}/verify', [AdminDashboardController::class, 'verifyProvider']);

        Route::get('/departments', [AdminDashboardController::class, 'manageDepartments']);
        Route::post('/departments', [AdminDashboardController::class, 'manageDepartments']);
        Route::put('/departments/{department}', [AdminDashboardController::class, 'updateDepartment']);
        Route::delete('/departments/{department}', [AdminDashboardController::class, 'deleteDepartment']);

        Route::get('/specialties', [AdminDashboardController::class, 'manageSpecialties']);
        Route::post('/specialties', [AdminDashboardController::class, 'manageSpecialties']);
        Route::put('/specialties/{specialty}', [AdminDashboardController::class, 'updateSpecialty']);
        Route::delete('/specialties/{specialty}', [AdminDashboardController::class, 'deleteSpecialty']);

        Route::get('/schedules', [\App\Http\Controllers\Api\ScheduleController::class, 'index']); // For admin overview
        Route::delete('/schedules/{providerSchedule}', [\App\Http\Controllers\Api\ScheduleController::class, 'destroy']);

        // Coupons & Pricing
        Route::apiResource('coupons', CouponController::class);
        Route::post('coupons/{coupon}/toggle', [CouponController::class, 'toggle']);

        // Payouts
        Route::get('/payouts', [PayoutController::class, 'index']);
        Route::post('/payouts/{payoutRequest}/status', [PayoutController::class, 'updateStatus']);

        // Content
        Route::apiResource('content', ContentController::class);

        // Notifications
        Route::get('/notifications/unread-stats', [AdminDashboardController::class, 'unreadStats']);
        Route::get('/received-notifications', [AdminDashboardController::class, 'receivedNotifications']);
        Route::post('/notifications/{notification}/seen', [AdminDashboardController::class, 'markAsSeen']);
        Route::apiResource('notifications', NotificationController::class);
        Route::post('notifications/{notification}/send', [NotificationController::class, 'send']);

        // Support Tickets (Admin Management)
        Route::get('/support/tickets', [\App\Http\Controllers\Api\SupportController::class, 'index']);
        Route::get('/support/tickets/{ticket}', [\App\Http\Controllers\Api\SupportController::class, 'show']);
        Route::post('/support/tickets/{ticket}/reply', [\App\Http\Controllers\Api\SupportController::class, 'reply']);
        Route::post('/support/tickets/{ticket}/status', [\App\Http\Controllers\Api\SupportController::class, 'updateStatus']);
    });

    // Support (User/Provider access)
    Route::post('/support/tickets', [\App\Http\Controllers\Api\SupportController::class, 'store']);
    Route::get('/my-support-tickets', [\App\Http\Controllers\Api\SupportController::class, 'index']);
});
