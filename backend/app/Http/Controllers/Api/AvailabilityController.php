<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AvailabilityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AvailabilityController extends Controller
{
    public function __construct(private readonly AvailabilityService $availability) {}

    /**
     * POST /api/availability/check (publik)
     */
    public function check(Request $request): JsonResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'string'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date'],
        ]);

        return response()->json(
            $this->availability->check($data['product_id'], $data['start_date'], $data['end_date'])
        );
    }

    /**
     * POST /api/availability/catalog (publik)
     */
    public function catalog(Request $request): JsonResponse
    {
        $data = $request->validate([
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date'],
        ]);

        return response()->json(
            $this->availability->catalog($data['start_date'], $data['end_date'])
        );
    }

    /**
     * POST /api/availability/schedule (publik, masking role bila login)
     */
    public function schedule(Request $request): JsonResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'string'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date'],
        ]);

        $user = $request->user('sanctum');
        $role = $user?->profile?->role;

        if ($role && $user->profile?->status !== 'ACTIVE') {
            $role = null;
        }

        return response()->json(
            $this->availability->schedule($role, $data['product_id'], $data['start_date'], $data['end_date'])
        );
    }
}
