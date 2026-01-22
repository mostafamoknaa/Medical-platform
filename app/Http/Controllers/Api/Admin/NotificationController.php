<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminNotification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index()
    {
        return response()->json(AdminNotification::latest()->get());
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

    public function send(AdminNotification $notification)
    {
        // Mock sending logic
        $notification->update(['sent_at' => now()]);
        return response()->json(['message' => 'Notification sent successfully']);
    }
}
