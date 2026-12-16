<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use Illuminate\Http\JsonResponse;

class InvoiceController extends Controller
{
    /**
     * GET /api/invoices — select "*, customer:customers(id,name,phone,address)"
     */
    public function index(): JsonResponse
    {
        $invoices = Invoice::with('customer:id,name,phone,address')
            ->orderByDesc('created_at')
            ->get();

        return response()->json($invoices);
    }

    /**
     * GET /api/invoices/{id} — customer(*) + booking[items[product]] + payments[*]
     */
    public function show(string $id): JsonResponse
    {
        $invoice = Invoice::with([
            'customer',
            'booking.items.product:id,name,product_code',
            'payments',
        ])->findOrFail($id);

        return response()->json($invoice);
    }

    /**
     * GET /api/invoices/booking/{bookingId} — maybeSingle: objek atau null
     */
    public function byBooking(string $bookingId): JsonResponse
    {
        $invoice = Invoice::where('booking_id', $bookingId)
            ->orderByDesc('created_at')
            ->first();

        return response()->json($invoice);
    }
}
