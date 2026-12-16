<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\DashboardService;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function __construct(private readonly DashboardService $dashboard) {}

    /**
     * GET /api/dashboard/stats
     */
    public function stats(): JsonResponse
    {
        return response()->json($this->dashboard->stats());
    }
}
