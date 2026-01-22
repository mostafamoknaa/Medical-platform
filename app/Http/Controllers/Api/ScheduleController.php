<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ProviderSchedule;
use Illuminate\Http\Request;

class ScheduleController extends Controller
{
    public function index(Request $request)
    {
        $provider = $request->user()->provider;
        if (!$provider) {
            return response()->json(['message' => 'Not a provider'], 403);
        }
        return response()->json($provider->schedules);
    }

    public function store(Request $request)
    {
        $provider = $request->user()->provider;
        if (!$provider) {
            return response()->json(['message' => 'Not a provider'], 403);
        }

        $request->validate([
            'day' => 'required|in:monday,tuesday,wednesday,thursday,friday,saturday,sunday',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
        ]);

        $schedule = $provider->schedules()->create($request->all());

        return response()->json($schedule, 201);
    }

    public function destroy(Request $request, ProviderSchedule $providerSchedule)
    {
        if ($providerSchedule->provider_id !== $request->user()->provider->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        $providerSchedule->delete();
        return response()->json(['message' => 'Schedule deleted']);
    }
}
