<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Rental;
use App\Services\RentalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RentalController extends Controller
{
    public function __construct(private readonly RentalService $rentals) {}

    /**
     * POST /api/rentals/{id}/return — port return_rental
     */
    public function returnRental(Request $request, string $id): JsonResponse
    {
        $request->validate([
            'actual_return_date' => ['nullable', 'date'],
            'late_fee' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
            'items' => ['nullable', 'array'],
            'items.*.rental_item_id' => ['required_with:items', 'string'],
            'items.*.inventory_item_id' => ['nullable', 'string'],
            'items.*.condition_return' => ['nullable', 'string'],
            'items.*.inventory_status' => ['nullable', 'string'],
            'items.*.damage_fee' => ['nullable', 'numeric', 'min:0'],
            'items.*.lost_fee' => ['nullable', 'numeric', 'min:0'],
            'items.*.notes' => ['nullable', 'string'],
        ]);

        $payload = array_merge($request->all(), ['rental_id' => $id]);

        return response()->json(
            $this->rentals->returnRental($request->user(), $payload)
        );
    }

    /**
     * GET /api/rentals — select "*, customer:customers(id,name,phone)"
     */
    public function index(): JsonResponse
    {
        $rentals = Rental::with('customer:id,name,phone')
            ->orderByDesc('created_at')
            ->get();

        return response()->json($rentals);
    }

    /**
     * GET /api/rentals/{id} — customer(*) + items[*] (product, inventory)
     */
    public function show(string $id): JsonResponse
    {
        $rental = Rental::with([
            'customer',
            'items.product:id,name,product_code',
            'items.inventory:id,sku',
        ])->findOrFail($id);

        return response()->json($rental);
    }
}
