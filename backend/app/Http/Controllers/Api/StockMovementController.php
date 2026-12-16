<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\StockMovement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StockMovementController extends Controller
{
    /**
     * GET /api/stock-movements — product(id,name) + inventory(id,sku), limit 200
     */
    public function index(): JsonResponse
    {
        $movements = StockMovement::with(['product:id,name', 'inventory:id,sku'])
            ->orderByDesc('created_at')
            ->limit(200)
            ->get();

        return response()->json($movements);
    }

    /**
     * POST /api/stock-movements
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'product_id' => ['nullable', 'string', 'exists:products,id'],
            'inventory_item_id' => ['nullable', 'string', 'exists:inventory_items,id'],
            'quantity' => ['nullable', 'integer'],
            'type' => ['required', 'string', 'in:STOCK_IN,RENTAL_OUT,RENTAL_RETURN,ADJUSTMENT,DAMAGE,MAINTENANCE,LOST'],
            'reference_type' => ['nullable', 'string', 'max:64'],
            'reference_id' => ['nullable', 'string', 'max:36'],
            'notes' => ['nullable', 'string'],
        ]);

        $data['user_id'] = $request->user()?->id;

        $movement = StockMovement::create($data);

        return response()->json($movement, 201);
    }
}
