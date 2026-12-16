<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AvailabilityService;
use Illuminate\Http\JsonResponse;

class PublicController extends Controller
{
    public function __construct(private readonly AvailabilityService $availability) {}

    /**
     * GET /api/public/catalog (anon)
     */
    public function catalog(): JsonResponse
    {
        return response()->json($this->availability->publicCatalog());
    }
}
