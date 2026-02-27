<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\Specialty;
use Illuminate\Http\Request;

class ServiceController extends Controller
{
    public function index(Request $request)
    {
        $query = Service::query();

        if ($request->has('specialty_id')) {
            $query->where('specialty_id', $request->specialty_id);
        }

        if ($request->has('department_id')) {
            $query->whereHas('specialty', function ($q) use ($request) {
                $q->where('department_id', $request->department_id);
            });
        }

        return response()->json($query->get());
    }

    public function show(Service $service)
    {
        return response()->json($service->load('specialty'));
    }

    public function specialties(Request $request)
    {
        $query = Specialty::query();
        if ($request->has('department_id')) {
            $query->where('department_id', $request->department_id);
        }
        return response()->json($query->get());
    }
}
