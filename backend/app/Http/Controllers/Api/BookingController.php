<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\BookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    public function __construct(private readonly BookingService $bookings) {}

    /**
     * POST /api/bookings — port create_booking
     */
    public function store(Request $request): JsonResponse
    {
        $this->validateItems($request);

        return response()->json(
            $this->bookings->create($request->user(), $request->all()),
            201
        );
    }

    /**
     * PUT /api/bookings/{id} — port update_booking
     */
    public function edit(Request $request, string $id): JsonResponse
    {
        $this->validateItems($request);

        return response()->json(
            $this->bookings->update($request->user(), $id, $request->all())
        );
    }

    /**
     * Validasi tipe payload booking. String error bisnis (customer_required,
     * items_required, invalid_dates, invalid_payload) tetap diangkat service.
     *
     * @return array<string, mixed>
     */
    private function validateItems(Request $request): array
    {
        return $request->validate([
            'customer_id' => ['nullable', 'string'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
            'event_date' => ['nullable', 'date'],
            'discount' => ['nullable', 'numeric'],
            'deposit' => ['nullable', 'numeric'],
            'notes' => ['nullable', 'string'],
            'status' => ['nullable', 'string'],
            'items' => ['nullable', 'array'],
            'items.*.product_id' => ['required_with:items', 'string'],
            'items.*.inventory_item_id' => ['nullable', 'string'],
            'items.*.quantity' => ['nullable', 'integer', 'min:1'],
            'items.*.rental_price' => ['nullable', 'numeric', 'min:0'],
            'items.*.notes' => ['nullable', 'string'],
        ]);
    }

    /**
     * POST /api/bookings/{id}/cancel — port cancel_booking
     */
    public function cancel(Request $request, string $id): JsonResponse
    {
        return response()->json(
            $this->bookings->cancel($request->user(), $id)
        );
    }

    /**
     * POST /api/bookings/{id}/checkout — port checkout_rental
     */
    public function checkout(Request $request, string $id): JsonResponse
    {
        $data = $request->validate([
            'pickup_date' => ['nullable', 'date'],
        ]);

        return response()->json(
            $this->bookings->checkout($request->user(), $id, $data['pickup_date'] ?? null)
        );
    }

    /**
     * GET /api/bookings — select "*, customer:customers(id,name,phone)"
     */
    public function index(): JsonResponse
    {
        $bookings = Booking::with('customer:id,name,phone')
            ->orderByDesc('created_at')
            ->get();

        return response()->json($bookings);
    }

    /**
     * GET /api/bookings/{id} — customer(*) + items[*] (product, inventory)
     */
    public function show(string $id): JsonResponse
    {
        $booking = Booking::with([
            'customer',
            'items.product:id,name,product_code',
            'items.inventory:id,sku',
        ])->findOrFail($id);

        return response()->json($booking);
    }

    /**
     * PATCH /api/bookings/{id}/shipping — info Ambil di Toko / Kiriman
     * (tidak mengubah item, stok, maupun availability)
     */
    public function updateShipping(Request $request, string $id): JsonResponse
    {
        $data = $request->validate([
            'pickup_method' => ['nullable', 'string', 'in:STORE_PICKUP,SHIPPING'],
            'shipping_recipient' => ['nullable', 'string', 'max:255'],
            'shipping_phone' => ['nullable', 'string', 'max:32'],
            'shipping_address' => ['nullable', 'string'],
            'shipping_date' => ['nullable', 'date'],
            'return_ship_date' => ['nullable', 'date'],
            'return_arrival_date' => ['nullable', 'date'],
            'shipping_notes' => ['nullable', 'string'],
            'shipping_courier' => ['nullable', 'string', 'max:255'],
            'shipping_tracking_number' => ['nullable', 'string', 'max:255'],
        ]);

        $booking = Booking::findOrFail($id);
        $booking->update($data);

        return response()->json($booking->fresh());
    }

    /**
     * PATCH /api/bookings/{id}/status
     */
    public function updateStatus(Request $request, string $id): JsonResponse
    {
        $statuses = [
            'DRAFT', 'PENDING', 'CONFIRMED', 'READY', 'PAID',
            'RENTED', 'COMPLETED', 'RETURNED', 'CANCELLED',
        ];

        $data = $request->validate([
            'status' => ['required', 'string', 'in:'.implode(',', $statuses)],
        ]);

        $booking = Booking::findOrFail($id);
        $booking->update($data);

        return response()->json($booking->fresh());
    }
}
