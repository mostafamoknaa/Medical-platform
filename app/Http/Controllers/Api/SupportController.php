<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SupportTicket;
use App\Models\SupportMessage;
use Illuminate\Http\Request;

class SupportController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $query = SupportTicket::with(['user', 'messages'])->latest();

        // Admins see all, users/providers see only theirs
        if (!$user->isAdminOrStaff()) {
            $query->where('user_id', $user->id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        return response()->json($query->paginate(10));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'subject' => 'required|string|max:255',
            'message' => 'required|string',
            'priority' => 'nullable|in:low,medium,high',
        ]);

        $ticket = SupportTicket::create([
            'user_id' => $request->user()->id,
            'subject' => $validated['subject'],
            'priority' => $validated['priority'] ?? 'medium',
            'status' => 'open',
        ]);

        SupportMessage::create([
            'support_ticket_id' => $ticket->id,
            'user_id' => $request->user()->id,
            'message' => $validated['message'],
        ]);

        return response()->json($ticket->load('messages'), 201);
    }

    public function show(SupportTicket $ticket)
    {
        $this->authorizeAccess($ticket);
        return response()->json($ticket->load(['user', 'messages.user']));
    }

    public function reply(Request $request, SupportTicket $ticket)
    {
        $this->authorizeAccess($ticket);

        $validated = $request->validate([
            'message' => 'required|string',
        ]);

        $message = SupportMessage::create([
            'support_ticket_id' => $ticket->id,
            'user_id' => $request->user()->id,
            'message' => $validated['message'],
        ]);

        // Auto-reopen if closed? Or just update status if admin replies
        if ($request->user()->isAdminOrStaff()) {
            $ticket->update(['status' => 'pending']);
        } else {
            $ticket->update(['status' => 'open']);
        }

        return response()->json($message->load('user'), 201);
    }

    public function updateStatus(Request $request, SupportTicket $ticket)
    {
        // Only admin can change status directly
        if (!$request->user()->isAdminOrStaff()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'status' => 'required|in:open,pending,resolved,closed',
        ]);

        $ticket->update(['status' => $validated['status']]);
        return response()->json($ticket);
    }

    protected function authorizeAccess(SupportTicket $ticket)
    {
        $user = auth()->user();
        if (!$user->isAdminOrStaff() && $ticket->user_id !== $user->id) {
            abort(403, 'Unauthorized');
        }
    }
}
