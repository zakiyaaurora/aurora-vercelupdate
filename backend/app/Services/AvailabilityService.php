<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Category;
use App\Models\InventoryItem;
use App\Models\Product;
use App\Models\Rental;
use Illuminate\Support\Facades\DB;

class AvailabilityService
{
    /**
     * Port dari public.check_availability() — { total, busy, available }.
     */
    public function check(string $productId, string $start, string $end): array
    {
        $today = today()->toDateString();

        $units = InventoryItem::where('product_id', $productId)
            ->whereNotIn('status', ['DAMAGED', 'LOST'])
            ->get();

        $total = $units->count();
        $busy = $units->filter(fn (InventoryItem $unit) => $this->isBusy($unit, $start, $end, $today))->count();

        return [
            'total' => $total,
            'busy' => $busy,
            'available' => max($total - $busy, 0),
        ];
    }

    /**
     * Port dari public.catalog_availability().
     *
     * @return array<int, array{product_id: string, total: int, busy: int, available: int}>
     */
    public function catalog(string $start, string $end): array
    {
        return Product::where('status', 'ACTIVE')
            ->pluck('id')
            ->map(fn (string $productId) => array_merge(
                ['product_id' => $productId],
                $this->check($productId, $start, $end)
            ))
            ->all();
    }

    /**
     * Port dari public.product_schedule() + product_schedule_public().
     * Masking role: anon -> tersamar, KASIR/STAFF -> +nomor, OWNER/ADMIN -> +telepon.
     *
     * @return array<string, mixed>
     */
    public function schedule(?string $role, string $productId, string $start, string $end): array
    {
        $today = today()->toDateString();
        $internal = $role !== null;
        $full = in_array($role, ['OWNER', 'ADMIN'], true);

        $product = Product::find($productId);

        $units = InventoryItem::where('product_id', $productId)
            ->whereNotIn('status', ['DAMAGED', 'LOST'])
            ->orderBy('sku')
            ->get()
            ->map(function (InventoryItem $unit) use ($internal, $full, $start, $end, $today) {
                $occupancies = array_merge(
                    $this->bookingOccupancies($unit->id, $start, $end, $internal, $full),
                    $this->rentalOccupancies($unit->id, $start, $end, $today, $internal, $full)
                );

                return [
                    'id' => $unit->id,
                    'sku' => $unit->sku,
                    'status' => $unit->status,
                    'condition' => $unit->condition,
                    'location' => $internal ? $unit->location : null,
                    'occupancies' => $occupancies,
                ];
            })
            ->values()
            ->all();

        return [
            'product' => $product ? [
                'id' => $product->id,
                'name' => $product->name,
                'product_code' => $product->product_code,
                'photo_url' => $product->photo_url,
            ] : null,
            'range' => ['start' => $start, 'end' => $end],
            'internal' => $internal,
            'availability' => $this->check($productId, $start, $end),
            'units' => $units,
        ];
    }

    /**
     * Port dari public.public_catalog() (anon).
     *
     * @return array<string, mixed>
     */
    public function publicCatalog(): array
    {
        $today = today()->toDateString();

        $categories = Category::where('status', 'ACTIVE')
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn ($c) => ['id' => $c->id, 'name' => $c->name])
            ->values()
            ->all();

        $products = Product::where('status', 'ACTIVE')
            ->with('category:id,name')
            ->orderBy('name')
            ->get()
            ->map(function (Product $product) use ($today) {
                $availability = $this->check($product->id, $today, $today);
                $total = $availability['total'];
                $available = $availability['available'];

                return [
                    'id' => $product->id,
                    'product_code' => $product->product_code,
                    'name' => $product->name,
                    'description' => $product->description,
                    'color' => $product->color,
                    'size' => $product->size,
                    'material' => $product->material,
                    'brand' => $product->brand,
                    'rental_price' => $product->rental_price,
                    'deposit' => $product->deposit,
                    'late_fee_per_day' => $product->late_fee_per_day,
                    'photo_url' => $product->photo_url,
                    'category_id' => $product->category_id,
                    'category_name' => $product->category?->name,
                    'total_units' => $total,
                    'available_today' => $available,
                    'availability_status' => match (true) {
                        $total === 0 => 'NO_STOCK',
                        $available <= 0 => 'UNAVAILABLE',
                        $available < $total => 'PARTIAL',
                        default => 'AVAILABLE',
                    },
                ];
            })
            ->values()
            ->all();

        return [
            'generated_at' => now()->toIso8601String(),
            'categories' => $categories,
            'products' => $products,
        ];
    }

    /**
     * Unit sibuk: maintenance, RENTED yang rentangnya menyentuh hari ini,
     * booking tumpang tindih, atau rental yang belum dikembalikan.
     */
    private function isBusy(InventoryItem $unit, string $start, string $end, string $today): bool
    {
        if ($unit->status === 'MAINTENANCE') {
            return true;
        }

        if ($unit->status === 'RENTED' && $start <= $today) {
            return true;
        }

        return $this->hasBookingOverlap($unit->id, $start, $end)
            || $this->hasRentalOverlap($unit->id, $start, $end, $today);
    }

    private function hasBookingOverlap(string $unitId, string $start, string $end): bool
    {
        return DB::table('booking_items as bi')
            ->join('bookings as b', 'b.id', '=', 'bi.booking_id')
            ->where('bi.inventory_item_id', $unitId)
            ->whereIn('b.status', ['PENDING', 'CONFIRMED', 'READY', 'PAID', 'RENTED'])
            ->where('b.start_date', '<=', $end)
            ->where('b.end_date', '>=', $start)
            ->exists();
    }

    private function hasRentalOverlap(string $unitId, string $start, string $end, string $today): bool
    {
        return DB::table('rental_items as ri')
            ->join('rentals as r', 'r.id', '=', 'ri.rental_id')
            ->where('ri.inventory_item_id', $unitId)
            ->whereIn('r.status', ['READY', 'BOOKED', 'OUT', 'ACTIVE', 'OVERDUE', 'LATE'])
            ->whereNull('r.actual_return_date')
            ->where('r.pickup_date', '<=', $end)
            ->whereRaw('GREATEST(COALESCE(r.due_date, r.pickup_date), ?) >= ?', [$today, $start])
            ->exists();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function bookingOccupancies(string $unitId, string $start, string $end, bool $internal, bool $full): array
    {
        $rows = Booking::whereIn('status', ['PENDING', 'CONFIRMED', 'READY', 'PAID'])
            ->where('start_date', '<=', $end)
            ->where('end_date', '>=', $start)
            ->whereHas('items', fn ($query) => $query->where('inventory_item_id', $unitId))
            ->with('customer:id,name,phone,whatsapp')
            ->orderBy('start_date')
            ->get();

        return $rows->map(fn (Booking $booking) => [
            'kind' => 'BOOKING',
            'ref_id' => $booking->id,
            'ref_number' => $internal ? $booking->booking_number : null,
            'status' => $booking->status,
            'start_date' => $booking->start_date?->toDateString(),
            'end_date' => $booking->end_date?->toDateString(),
            'is_overdue' => false,
            'customer_name' => $internal ? ($booking->customer?->name ?? 'Pelanggan') : 'Sudah disewa',
            'customer_phone' => $full ? ($booking->customer?->whatsapp ?? $booking->customer?->phone) : null,
            'customer_id' => $internal ? $booking->customer_id : null,
        ])->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function rentalOccupancies(string $unitId, string $start, string $end, string $today, bool $internal, bool $full): array
    {
        $rows = Rental::whereIn('status', ['READY', 'BOOKED', 'OUT', 'ACTIVE', 'OVERDUE', 'LATE'])
            ->whereNull('actual_return_date')
            ->where('pickup_date', '<=', $end)
            ->whereRaw('GREATEST(COALESCE(due_date, pickup_date), ?) >= ?', [$today, $start])
            ->whereHas('items', fn ($query) => $query->where('inventory_item_id', $unitId))
            ->with('customer:id,name,phone,whatsapp')
            ->orderBy('pickup_date')
            ->get();

        return $rows->map(function (Rental $rental) use ($today, $internal, $full) {
            $due = $rental->due_date?->toDateString() ?? $rental->pickup_date->toDateString();
            $effectiveEnd = $due > $today ? $due : $today;

            return [
                'kind' => 'RENTAL',
                'ref_id' => $rental->id,
                'ref_number' => $internal ? $rental->rental_number : null,
                'status' => $rental->status,
                'start_date' => $rental->pickup_date?->toDateString(),
                'end_date' => $effectiveEnd,
                'is_overdue' => $due < $today,
                'customer_name' => $internal ? ($rental->customer?->name ?? 'Pelanggan') : 'Sedang disewa',
                'customer_phone' => $full ? ($rental->customer?->whatsapp ?? $rental->customer?->phone) : null,
                'customer_id' => $internal ? $rental->customer_id : null,
            ];
        })->all();
    }
}
