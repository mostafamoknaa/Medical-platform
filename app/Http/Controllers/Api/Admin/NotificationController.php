<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminNotification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function __construct()
    {
        \Illuminate\Support\Facades\App::setLocale('ar');
    }

    public function index(Request $request)
    {
        $query = AdminNotification::latest();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where('title', 'like', "%{$search}%")
                ->orWhere('message', 'like', "%{$search}%");
        }

        return response()->json($query->paginate(10));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'message' => 'required|string',
            'target' => 'required|in:all,users,providers',
            'scheduled_at' => 'nullable|date',
        ]);

        $notification = AdminNotification::create($validated);
        return response()->json($notification, 201);
    }

    public function update(Request $request, AdminNotification $notification)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'message' => 'required|string',
            'target' => 'required|in:all,users,providers',
            'scheduled_at' => 'nullable|date',
        ]);

        $notification->update($validated);
        return response()->json($notification);
    }

    public function destroy(AdminNotification $notification)
    {
        $notification->delete();
        return response()->json(['message' => 'Notification deleted']);
    }

    public function send(AdminNotification $notification, \App\Services\FcmService $fcm)
    {
        // 1. Update database status
        $notification->update([
            'sent_at' => now(),
            'status' => 'sent'
        ]);

        // 2. Determine target users
        $query = \App\Models\User::whereNotNull('fcm_token');
        if ($notification->target === 'users') {
            $query->where('role', 'user');
        } elseif ($notification->target === 'providers') {
            $query->where('role', 'provider');
        }

        // 3. Dispatch Push Notifications
        $users = $query->get();
        foreach ($users as $user) {
            $fcm->sendPushNotification(
                $user->fcm_token,
                $notification->title,
                $notification->message
            );
        }

        return response()->json([
            'message' => 'Notification sent successfully',
            'push_count' => $users->count()
        ]);
    }
}
