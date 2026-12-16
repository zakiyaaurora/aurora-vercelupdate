<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Rental;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    /**
     * GET /api/reports/payments?start=&end=
     */
    public function payments(Request $request): JsonResponse
    {
        ['start' => $start, 'end' => $end] = $this->range($request);

        $rows = Payment::with('customer:id,name')
            ->whereBetween('payment_date', [$start, $end])
            ->orderBy('payment_date')
            ->get();

        return response()->json($rows);
    }

    /**
     * GET /api/reports/bookings?start=&end=
     */
    public function bookings(Request $request): JsonResponse
    {
        ['start' => $start, 'end' => $end] = $this->range($request);

        $rows = Booking::with('customer:id,name')
            ->whereBetween('booking_date', [$start, $end])
            ->orderBy('booking_date')
            ->get();

        return response()->json($rows);
    }

    /**
     * GET /api/reports/rentals?start=&end=
     */
    public function rentals(Request $request): JsonResponse
    {
        ['start' => $start, 'end' => $end] = $this->range($request);

        $rows = Rental::with('customer:id,name')
            ->whereBetween('pickup_date', [$start, $end])
            ->orderBy('pickup_date')
            ->get();

        return response()->json($rows);
    }

    /**
     * @return array{start: string, end: string}
     */
    private function range(Request $request): array
    {
        return $request->validate([
            'start' => ['required', 'date'],
            'end' => ['required', 'date', 'after_or_equal:start'],
        ]);
    }
}
