<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Consultation;
use App\Services\ZoomService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ConsultationController extends Controller
{
    protected $zoomService;

    public function __construct(ZoomService $zoomService)
    {
        $this->zoomService = $zoomService;
    }

    /**
     * List consultations for the authenticated user/provider.
     */
    public function index(Request $request)
    {
        $user = $request->user();
        if ($user->role === 'provider') {
            $consultations = Consultation::where('provider_id', $user->provider->id)
                ->with('user')
                ->latest()
                ->paginate(20);
        } else {
            $consultations = $user->consultations()
                ->with('provider.user')
                ->latest()
                ->paginate(20);
        }

        return response()->json($consultations);
    }

    /**
     * Book a new consultation.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'provider_id' => 'required|exists:providers,id',
            'type' => 'required|in:text,voice,video',
            'scheduled_at' => 'required|date|after:now',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $consultation = $request->user()->consultations()->create([
            'provider_id' => $request->provider_id,
            'type' => $request->type,
            'scheduled_at' => $request->scheduled_at,
            'status' => 'pending',
        ]);

        // If it's a video or voice call, we can pre-create a Zoom meeting if credentials exist
        if (in_array($request->type, ['voice', 'video'])) {
            $meeting = $this->zoomService->createMeeting(
                "Medical Consultation #{$consultation->id}",
                $consultation->scheduled_at
            );

            if ($meeting) {
                $consultation->update([
                    'zoom_meeting_id' => $meeting['id'],
                    'zoom_start_url' => $meeting['start_url'],
                    'zoom_join_url' => $meeting['join_url'],
                ]);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Consultation booked successfully',
            'consultation' => $consultation
        ], 201);
    }

    /**
     * Show consultation details.
     */
    public function show(Request $request, $id)
    {
        $user = $request->user();
        $query = Consultation::with(['user', 'provider.user']);

        if ($user->role === 'provider') {
            $consultation = $query->where('provider_id', $user->provider->id)->find($id);
        } else {
            $consultation = $query->where('user_id', $user->id)->find($id);
        }

        if (!$consultation) {
            return response()->json(['message' => 'Consultation not found'], 404);
        }

        return response()->json($consultation);
    }
}
