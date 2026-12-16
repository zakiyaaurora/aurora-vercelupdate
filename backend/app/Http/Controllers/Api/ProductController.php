<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    /**
     * POST /api/products/photo — simpan ke public/uploads/products/<uuid>.<ext>
     * (pengganti supabase.storage bucket "product-images")
     */
    public function uploadPhoto(Request $request): JsonResponse
    {
        $request->validate([
            'photo' => ['required', 'file', 'image', 'max:5120'],
        ]);

        $file = $request->file('photo');
        $name = Str::uuid().'.'.strtolower($file->getClientOriginalExtension());

        $file->move(public_path('uploads/products'), $name);

        return response()->json([
            'url' => rtrim(config('app.url'), '/').'/uploads/products/'.$name,
            'path' => 'uploads/products/'.$name,
        ], 201);
    }

    /**
     * GET /api/products — select "*, category:categories(id,name)"
     */
    public function index(): JsonResponse
    {
        $products = Product::with('category:id,name')
            ->orderByDesc('created_at')
            ->get();

        return response()->json($products);
    }

    /**
     * GET /api/products/{id}
     */
    public function show(string $id): JsonResponse
    {
        return response()->json(
            Product::with('category:id,name')->findOrFail($id)
        );
    }

    /**
     * POST /api/products
     */
    public function store(Request $request): JsonResponse
    {
        $product = Product::create($this->validated($request));

        return response()->json($product, 201);
    }

    /**
     * PUT /api/products/{id}
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $product = Product::findOrFail($id);
        $product->update($this->validated($request, update: true));

        return response()->json($product->fresh());
    }

    /**
     * DELETE /api/products/{id}
     */
    public function destroy(string $id): JsonResponse
    {
        Product::findOrFail($id)->delete();

        return response()->json(['success' => true]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, bool $update = false): array
    {
        $required = $update ? ['sometimes'] : ['required'];

        return $request->validate([
            'name' => [...$required, 'string', 'max:255'],
            'product_code' => ['nullable', 'string', 'max:64'],
            'category_id' => ['nullable', 'string', 'exists:categories,id'],
            'description' => ['nullable', 'string'],
            'color' => ['nullable', 'string', 'max:255'],
            'size' => ['nullable', 'string', 'max:64'],
            'material' => ['nullable', 'string', 'max:255'],
            'brand' => ['nullable', 'string', 'max:255'],
            'rental_price' => ['nullable', 'numeric', 'min:0'],
            'deposit' => ['nullable', 'numeric', 'min:0'],
            'late_fee_per_day' => ['nullable', 'numeric', 'min:0'],
            'purchase_price' => ['nullable', 'numeric', 'min:0'],
            'status' => ['nullable', 'string', 'in:ACTIVE,INACTIVE'],
            'photo_url' => ['nullable', 'string'],
        ]);
    }
}
