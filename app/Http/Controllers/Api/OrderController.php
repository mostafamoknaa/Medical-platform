<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $query = Order::query();

        if ($user->role === 'provider') {
            $query->where('provider_id', $user->provider->id);
        } else {
            $query->where('user_id', $user->id);
        }

        if ($request->has('status')) {
            if ($request->status === 'active') {
                $query->whereIn('status', ['pending', 'accepted', 'on_the_way', 'arrived']);
            } else {
                $query->where('status', $request->status);
            }
        }

        return response()->json($query->with(['user', 'provider.user', 'service', 'familyMember', 'attachments'])->latest()->get());
    }

    public function store(Request $request)
    {
        $request->validate([
            'service_id' => 'required|exists:services,id',
            'family_member_id' => 'nullable|exists:family_members,id',
            'scheduled_at' => 'required|date|after:now',
            'address' => 'required|string',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            'notes' => 'nullable|string',
            'payment_method' => 'required|in:cash,wallet,insurance,epayment',
            'requested_supplies' => 'nullable|array',
            'attachments' => 'nullable|array',
            'attachments.*' => 'file|mimes:pdf,jpg,png,jpeg|max:5120',
        ]);

        $order = $request->user()->orders()->create($request->all());

        if ($request->hasFile('attachments')) {
            foreach ($request->file('attachments') as $file) {
                $order->attachments()->create([
                    'file_path' => $file->store('order_attachments', 'public'),
                    'file_type' => $file->getClientOriginalExtension(),
                    'attachment_name' => $file->getClientOriginalName(),
                    'attachment_type' => 'patient_upload',
                ]);
            }
        }

        return response()->json([
            'message' => 'Order placed successfully',
            'order' => $order
        ], 201);
    }

    public function updateStatus(Request $request, Order $order)
    {
        $user = $request->user();

        // Only the assigned provider or admin can update status
        if ($user->role !== 'admin' && (!$user->provider || $order->provider_id !== $user->provider->id)) {
            // Initial acceptance allows any verified provider to take the order if provider_id is null
            if ($request->status === 'accepted' && $order->provider_id === null && $user->role === 'provider' && $user->provider->verification_status === 'approved') {
                $order->provider_id = $user->provider->id;
            } else {
                return response()->json(['message' => 'Unauthorized'], 403);
            }
        }

        $request->validate([
            'status' => 'required|in:pending,accepted,on_the_way,arrived,completed,cancelled',
        ]);

        $order->status = $request->status;
        $order->save();

        return response()->json([
            'message' => 'Order status updated',
            'order' => $order
        ]);
    }

    public function complete(Request $request, Order $order)
    {
        $user = $request->user();

        if (!$user->provider || $order->provider_id !== $user->provider->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'medical_notes' => 'required|string',
            'prescriptions' => 'nullable|array',
            'digital_signature' => 'required|string', // Base64 or file path
            'reports' => 'nullable|array',
            'reports.*.file' => 'required|file|mimes:pdf,jpg,png,jpeg|max:5120',
            'reports.*.type' => 'required|in:medical_report,lab_result,x_ray',
            'reports.*.name' => 'required|string',
        ]);

        $order->update([
            'status' => 'completed',
            'medical_notes' => $request->medical_notes,
            'prescriptions' => $request->prescriptions,
            'digital_signature' => $request->digital_signature,
            'completed_at' => now(),
        ]);

        if ($request->has('reports')) {
            foreach ($request->reports as $report) {
                if (isset($report['file']) && $report['file'] instanceof \Illuminate\Http\UploadedFile) {
                    $order->attachments()->create([
                        'file_path' => $report['file']->store('medical_reports', 'public'),
                        'file_type' => $report['file']->getClientOriginalExtension(),
                        'attachment_name' => $report['name'],
                        'attachment_type' => $report['type'],
                    ]);
                }
            }
        }

        return response()->json([
            'message' => 'Order completed successfully',
            'order' => $order
        ]);
    }

    public function invoice(Request $request, Order $order)
    {
        $user = $request->user();

        if ($order->user_id !== $user->id && (!$user->provider || $order->provider_id !== $user->provider->id) && !$user->isAdminOrStaff()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        // Return invoice data. In a real app, this might return a PDF download link or stream.
        return response()->json([
            'invoice_id' => 'INV-' . str_pad($order->id, 6, '0', STR_PAD_LEFT),
            'order_id' => $order->id,
            'user' => $order->user->name ?? 'N/A',
            'provider' => $order->provider->user->name ?? 'Not Assigned',
            'service' => $order->service->name_ar ?? 'N/A',
            'total_amount' => $order->service->price ?? 0,
            'status' => $order->payment_status ?? 'pending',
            'date' => $order->completed_at ? $order->completed_at->toDateString() : $order->created_at->toDateString(),
        ]);
    }
}
