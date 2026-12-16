<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Customer;
use App\Models\InventoryItem;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Rental;

class DashboardService
{
    /**
     * Port dari public.dashboard_stats() + cleaning_units (dibaca UI).
     *
     * @return array<string, mixed>
     */
    public function stats(): array
    {
        $today = today();
        $startOfMonth = $today->copy()->startOfMonth()->toDateString();
        $endOfMonth = $today->copy()->endOfMonth()->toDateString();

        $activeBookingStatuses = ['PENDING', 'CONFIRMED', 'READY', 'PAID'];

        return [
            'total_products' => Product::count(),
            'total_units' => InventoryItem::count(),
            'available_units' => InventoryItem::where('status', 'AVAILABLE')->count(),
            'rented_units' => InventoryItem::where('status', 'RENTED')->count(),
            'maintenance_units' => InventoryItem::where('status', 'MAINTENANCE')->count(),
            'cleaning_units' => InventoryItem::where('status', 'MAINTENANCE')->count(),
            'damaged_units' => InventoryItem::whereIn('status', ['DAMAGED', 'LOST'])->count(),
            'total_customers' => Customer::count(),
            'bookings_today' => Booking::where('booking_date', $today->toDateString())->count(),
            'upcoming_bookings' => Booking::where('start_date', '>=', $today->toDateString())
                ->whereIn('status', $activeBookingStatuses)
                ->count(),
            'active_rentals' => Rental::whereIn('status', ['OUT', 'ACTIVE', 'OVERDUE', 'LATE'])->count(),
            'overdue_rentals' => Rental::whereIn('status', ['OUT', 'ACTIVE'])
                ->where('due_date', '<', $today->toDateString())
                ->whereNull('actual_return_date')
                ->count(),
            'revenue_today' => $this->revenue($today->toDateString(), $today->toDateString()),
            'revenue_month' => $this->revenue($startOfMonth, $endOfMonth),
            'receivables' => (float) Invoice::whereIn('status', ['UNPAID', 'PARTIAL'])->sum('remaining'),
            'payments_today' => Payment::where('payment_date', $today->toDateString())->count(),
            'revenue_7days' => collect(range(6, 0))->map(function (int $offset) use ($today) {
                $day = $today->copy()->subDays($offset)->toDateString();

                return [
                    'date' => $day,
                    'amount' => $this->revenue($day, $day),
                ];
            })->values()->all(),
        ];
    }

    private function revenue(string $start, string $end): float
    {
        return (float) Payment::whereBetween('payment_date', [$start, $end])
            ->where('payment_type', '!=', 'REFUND')
            ->sum('amount');
    }
}
