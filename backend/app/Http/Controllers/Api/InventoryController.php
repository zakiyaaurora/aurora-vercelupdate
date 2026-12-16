<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\InventoryItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InventoryController extends Controller
{
    /**
     * GET /api/inventory — select "*, product:products(id,name,product_code,rental_price)"
     */
    public function index(): JsonResponse
    {
        $items = InventoryItem::with('product:id,name,product_code,rental_price')
            ->orderByDesc('created_at')
            ->get();

        return response()->json($items);
    }

    /**
     * GET /api/inventory/by-product/{productId} — select * order sku
     */
    public function byProduct(string $productId): JsonResponse
    {
        $items = InventoryItem::where('product_id', $productId)
            ->orderBy('sku')
            ->get();

        return response()->json($items);
    }

    /**
     * POST /api/inventory
     */
    public function store(Request $request): JsonResponse
    {
        $item = InventoryItem::create($this->validated($request));

        return response()->json($item, 201);
    }

    /**
     * PUT /api/inventory/{id}
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $item = InventoryItem::findOrFail($id);
        $item->update($this->validated($request, update: true));

        return response()->json($item->fresh());
    }

    /**
     * DELETE /api/inventory/{id}
     */
    public function destroy(string $id): JsonResponse
    {
        InventoryItem::findOrFail($id)->delete();

        return response()->json(['success' => true]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, bool $update = false): array
    {
        $product = $update ? ['sometimes', 'string', 'exists:products,id'] : ['required', 'string', 'exists:products,id'];

        return $request->validate([
            'product_id' => $product,
            'sku' => ['nullable', 'string', 'max:64'],
            'serial_number' => ['nullable', 'string', 'max:255'],
            'condition' => ['nullable', 'string', 'in:GOOD,MINOR_DAMAGE,DAMAGED,NEEDS_REPAIR'],
            'status' => ['nullable', 'string', 'in:AVAILABLE,BOOKED,RENTED,MAINTENANCE,DAMAGED,LOST,RESERVED'],
            'location' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
        ]);
    }
}
