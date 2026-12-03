<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AppTimingService;
use Illuminate\Http\Request;

class AppTimingController extends Controller
{
    public function index(Request $request, AppTimingService $service)
    {
        return response()->json(['status' => true] + $service->forUser($request->user()));
    }

    public function alarm(Request $request, AppTimingService $service)
    {
        return response()->json(['status' => true, 'server_time' => now(AppTimingService::TIMEZONE)->toIso8601String(), 'data' => $service->alarm($request->user()), 'alarms' => $service->alarms($request->user())]);
    }
}
