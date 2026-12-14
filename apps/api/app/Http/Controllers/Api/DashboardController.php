<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

/**
 * Placeholder data for the dashboard until projects and tasks exist.
 * The Nuxt dashboard falls back to its own defaults for missing fields.
 */
class DashboardController extends Controller
{
    public function stats(): JsonResponse
    {
        return response()->json(new \stdClass);
    }

    public function activity(): JsonResponse
    {
        return response()->json([
            ['avatar' => null, 'name' => null, 'action' => 'No activity yet.', 'time' => 'now', 'icon' => 'info'],
        ]);
    }

    public function myTasks(): JsonResponse
    {
        return response()->json([]);
    }
}
