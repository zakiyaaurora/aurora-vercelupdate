<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\CustomerRequestService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerRequestController extends Controller
{
    public function __construct(private readonly CustomerRequestService $requests) {}

    /**
     * POST /api/customer-requests (anon)
     */
    public function submit(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['nullable', 'string'],
            'phone' => ['nullable', 'string'],
            'product_id' => ['nullable', 'string'],
            'rental_start_date' => ['nullable', 'date'],
            'rental_end_date' => ['nullable', 'date'],
        ]);

        return response()->json(
            $this->requests->submit($request->all()),
            201
        );
    }

    /**
     * GET /api/customer-requests?status=
     */
    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'status' => ['nullable', 'string', 'in:PENDING,APPROVED,REJECTED'],
        ]);

        return response()->json(
            $this->requests->list($data['status'] ?? null)
        );
    }

    /**
     * POST /api/customer-requests/{id}/process
     */
    public function process(Request $request, string $id): JsonResponse
    {
        $data = $request->validate([
            'action' => ['required', 'string', 'in:APPROVE,REJECT'],
            'rejection_reason' => ['nullable', 'string'],
        ]);

        return response()->json(
            $this->requests->process(
                $request->user(),
                $id,
                strtoupper($data['action']),
                $data['rejection_reason'] ?? null
            )
        );
    }
}
