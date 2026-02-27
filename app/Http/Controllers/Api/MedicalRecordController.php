<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Order;
use App\Models\OrderAttachment;

class MedicalRecordController extends Controller
{
    /**
     * Get list of medical reports (X-Rays, Lab Results, Reports).
     */
    public function reports(Request $request)
    {
        $user = $request->user();

        // Get attachments from user's completed orders where type is medical related
        $reports = OrderAttachment::whereHas('order', function ($q) use ($user) {
            $q->where('user_id', $user->id)
                ->where('status', 'completed');
        })
            ->whereIn('attachment_type', ['medical_report', 'lab_result', 'x_ray'])
            ->with(['order.provider.user']) // To show who added it
            ->latest()
            ->get()
            ->map(function ($attachment) {
                return [
                    'id' => $attachment->id,
                    'title' => $attachment->attachment_name,
                    'type' => $attachment->attachment_type, // 'medical_report', 'lab_result', 'x_ray'
                    'doctor_name' => $attachment->order->provider->user->name ?? 'Unknown',
                    'date' => $attachment->created_at->format('Y-m-d'),
                    'file_url' => asset('storage/' . $attachment->file_path),
                    'file_size' => '2.4 MB', // In real app, calculate from file
                ];
            });

        return response()->json($reports);
    }

    /**
     * Get list of prescriptions from completed orders.
     */
    public function prescriptions(Request $request)
    {
        $user = $request->user();

        // Prescriptions are stored as JSON in the 'orders' table
        $prescriptions = Order::where('user_id', $user->id)
            ->where('status', 'completed')
            ->whereNotNull('prescriptions')
            ->with(['provider.user'])
            ->latest()
            ->get()
            ->flatMap(function ($order) {
                // Prescriptions usually array due to casts, but handle string just in case
                $meds = $order->prescriptions;
                if (is_string($meds)) {
                    $meds = json_decode($meds, true);
                }

                if (!is_array($meds))
                    return [];

                return collect($meds)->map(function ($med) use ($order) {
                    return [
                        'id' => $order->id . '-' . uniqid(), // Virtual ID
                        'medicine_name' => $med['medicine'] ?? 'Unknown', // e.g. "Panadol 500mg"
                        'doctor_name' => $order->provider->user->name ?? 'Unknown',
                        'dosage' => $med['dosage'] ?? '', // "Twice a day"
                        'duration' => $med['duration'] ?? '', // "5 days"
                        'date' => $order->completed_at ? $order->completed_at->format('Y-m-d') : $order->updated_at->format('Y-m-d'),
                    ];
                });
            })
            ->values();

        return response()->json($prescriptions);
    }
}
