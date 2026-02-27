<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\Auth\OTPController;
use App\Http\Controllers\Api\UserDocumentController;
use App\Http\Controllers\Api\ProviderDocumentController;
use App\Http\Controllers\Api\Admin\AdminDashboardController;
use App\Http\Controllers\Api\Admin\CouponController;
use App\Http\Controllers\Api\Admin\PayoutController;
use App\Http\Controllers\Api\Admin\ContentController;
use App\Http\Controllers\Api\Admin\NotificationController;


// OTP Authentication Routes
Route::post('/auth/send-otp', [OTPController::class, 'sendOTP']);
Route::post('/auth/verify-otp', [OTPController::class, 'verifyOTP']);
Route::post('/auth/resend-otp', [OTPController::class, 'resendOTP']);

Route::post('/register', [AuthController::class, 'register']);
Route::post('/register-provider', [AuthController::class, 'registerProvider']);
Route::post('/login', [AuthController::class, 'login']);
Route::post('/verify-otp', [AuthController::class, 'verifyOtp']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', function (Request $request) {
        return $request->user()->load(['provider', 'familyMembers']);
    });
    Route::put('/user/profile', [AuthController::class, 'updateProfile']);
    Route::post('/user/profile', [\App\Http\Controllers\Api\MedicalProfileController::class, 'update']);
    Route::get('/user/medical-history', [\App\Http\Controllers\Api\MedicalProfileController::class, 'history']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // Family Members
    Route::apiResource('family-members', \App\Http\Controllers\Api\FamilyMemberController::class);

    // Wallet
    Route::get('/wallet/balance', [\App\Http\Controllers\Api\WalletController::class, 'balance']);
    Route::get('/wallet/transactions', [\App\Http\Controllers\Api\WalletController::class, 'transactions']);

    // Provider Specific segment
    Route::middleware('role:provider')->group(function () {
        Route::get('/provider/dashboard', [\App\Http\Controllers\Api\ProviderController::class, 'dashboard']);
        Route::post('/provider/location', [\App\Http\Controllers\Api\ProviderController::class, 'updateLocation']);
        Route::get('/provider/wallet/stats', [\App\Http\Controllers\Api\WalletController::class, 'providerStats']);
        Route::get('/provider/payouts', [\App\Http\Controllers\Api\WalletController::class, 'payouts']);
    });

    // Reviews & Ratings
    Route::get('/providers/{provider}/reviews', [\App\Http\Controllers\Api\ReviewController::class, 'index']);
    Route::post('/reviews', [\App\Http\Controllers\Api\ReviewController::class, 'store']);

    // Notifications
    Route::get('/notifications', [\App\Http\Controllers\Api\NotificationController::class, 'index']);
    Route::get('/notifications/unread-count', [\App\Http\Controllers\Api\NotificationController::class, 'unreadCount']);
    Route::post('/notifications/{id}/read', [\App\Http\Controllers\Api\NotificationController::class, 'markAsRead']);
    Route::post('/notifications/read-all', [\App\Http\Controllers\Api\NotificationController::class, 'markAllAsRead']);

    // User Documents
    Route::get('/users/documents', [UserDocumentController::class, 'index']);
    Route::post('/users/documents', [UserDocumentController::class, 'store']);
    Route::get('/users/documents/{id}', [UserDocumentController::class, 'show']);
    Route::delete('/users/documents/{id}', [UserDocumentController::class, 'destroy']);

    // Provider Documents
    Route::get('/provider/documents', [ProviderDocumentController::class, 'index']);
    Route::post('/provider/documents', [ProviderDocumentController::class, 'store']);
    Route::get('/provider/documents/{id}', [ProviderDocumentController::class, 'show']);
    Route::delete('/provider/documents/{id}', [ProviderDocumentController::class, 'destroy']);

    // Services
    Route::get('/departments', [\App\Http\Controllers\Api\DepartmentController::class, 'index']);
    Route::get('/specialties', [\App\Http\Controllers\Api\ServiceController::class, 'specialties']);
    Route::get('/services', [\App\Http\Controllers\Api\ServiceController::class, 'index']);
    Route::get('/services/{service}', [\App\Http\Controllers\Api\ServiceController::class, 'show']);

    // Health Tips
    Route::get('/health-tips', [\App\Http\Controllers\Api\HealthTipController::class, 'index']);

    // Coupons
    Route::post('/coupons/validate', [\App\Http\Controllers\Api\CouponController::class, 'validateCode']);

    // Settings & Contact Info
    Route::get('/settings', [\App\Http\Controllers\Api\SettingsController::class, 'index']);

    // Schedules (Providers)
    Route::get('/schedules', [\App\Http\Controllers\Api\ScheduleController::class, 'index']);
    Route::post('/schedules', [\App\Http\Controllers\Api\ScheduleController::class, 'store']);
    Route::delete('/schedules/{providerSchedule}', [\App\Http\Controllers\Api\ScheduleController::class, 'destroy']);

    // Orders
    Route::get('/orders', [\App\Http\Controllers\Api\OrderController::class, 'index']);
    Route::post('/orders', [\App\Http\Controllers\Api\OrderController::class, 'store']);
    Route::post('/orders/{order}/status', [\App\Http\Controllers\Api\OrderController::class, 'updateStatus']);
    Route::post('/orders/{order}/complete', [\App\Http\Controllers\Api\OrderController::class, 'complete']);
    Route::get('/orders/{order}/invoice', [\App\Http\Controllers\Api\OrderController::class, 'invoice']);

    // Consultations
    Route::apiResource('consultations', \App\Http\Controllers\Api\ConsultationController::class);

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
        Route::get('/security-stats', [AdminDashboardController::class, 'securityStats']);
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

        Route::get('/services', [AdminDashboardController::class, 'manageServices']);
        Route::post('/services', [AdminDashboardController::class, 'manageServices']);
        Route::put('/services/{service}', [AdminDashboardController::class, 'updateService']);
        Route::delete('/services/{service}', [AdminDashboardController::class, 'deleteService']);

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
        Route::apiResource('health-tips', \App\Http\Controllers\Api\HealthTipController::class);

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

    // Medical Records & Appointments
    Route::get('medical-records/reports', [\App\Http\Controllers\Api\MedicalRecordController::class, 'reports']);
    Route::get('medical-records/prescriptions', [\App\Http\Controllers\Api\MedicalRecordController::class, 'prescriptions']);

    // Support (User/Provider access)
    Route::post('/support/tickets', [\App\Http\Controllers\Api\SupportController::class, 'store']);
    Route::get('/my-support-tickets', [\App\Http\Controllers\Api\SupportController::class, 'index']);
});
