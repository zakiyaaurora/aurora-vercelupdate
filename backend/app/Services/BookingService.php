<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\InventoryItem;
use App\Models\Invoice;
use App\Models\Rental;
use App\Models\RentalItem;
use App\Models\StockMovement;
use App\Models\User;
use App\Support\NumberFormatter;
use Illuminate\Support\Facades\DB;

class BookingService
{
    public function __construct(private readonly AvailabilityService $availability) {}

    /**
     * Port dari public.create_booking() — transaksional + validasi ketersediaan.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function create(?User $user, array $payload): array
    {
        if (! $user) {
            throw new BusinessException('unauthorized');
        }

        $customerId = $payload['customer_id'] ?? null;
        $start = $payload['start_date'] ?? null;
        $end = $payload['end_date'] ?? null;
        $items = is_array($payload['items'] ?? null) ? $payload['items'] : [];

        if (! $customerId) {
            throw new BusinessException('customer_required');
        }
        if ($items === []) {
            throw new BusinessException('items_required');
        }
        if (! $start || ! $end || $end < $start) {
            throw new BusinessException('invalid_dates');
        }

        return DB::transaction(function () use ($user, $payload, $customerId, $start, $end, $items) {
            foreach ($items as $item) {
                $productId = $item['product_id'] ?? null;
                $quantity = (int) ($item['quantity'] ?? 1);
                $availability = $this->availability->check($productId, $start, $end);

                if ($availability['available'] < $quantity) {
                    throw new BusinessException(
                        sprintf('not_available:%s:%d', $productId, $availability['available'])
                    );
                }
            }

            $bookingNumber = NumberFormatter::format('BK');
            $booking = Booking::create([
                'booking_number' => $bookingNumber,
                'customer_id' => $customerId,
                'booking_date' => today()->toDateString(),
                'event_date' => $payload['event_date'] ?? null,
                'start_date' => $start,
                'end_date' => $end,
                'status' => $payload['status'] ?? 'CONFIRMED',
                'discount' => (float) ($payload['discount'] ?? 0),
                'deposit' => (float) ($payload['deposit'] ?? 0),
                'notes' => $payload['notes'] ?? null,
                'created_by' => $user->id,
            ]);

            $subtotal = 0;
            $used = [];

            foreach ($items as $item) {
                $productId = $item['product_id'];
                $quantity = max((int) ($item['quantity'] ?? 1), 1);
                $price = (float) ($item['rental_price'] ?? 0);
                $explicitUnit = $item['inventory_item_id'] ?? null;

                for ($n = 1; $n <= $quantity; $n++) {
                    $unitId = ($n === 1 && $explicitUnit)
                        ? $explicitUnit
                        : $this->pickUnit($productId, $start, $end, $used);

                    if (! $unitId) {
                        throw new BusinessException(
                            sprintf('not_available:%s:%d', $productId, $n - 1)
                        );
                    }

                    $used[] = $unitId;

                    BookingItem::create([
                        'booking_id' => $booking->id,
                        'product_id' => $productId,
                        'inventory_item_id' => $unitId,
                        'quantity' => 1,
                        'rental_price' => $price,
                        'subtotal' => $price,
                        'notes' => $item['notes'] ?? null,
                    ]);

                    $subtotal += $price;
                }
            }

            $total = $subtotal - (float) ($payload['discount'] ?? 0);
            $booking->update(['subtotal' => $subtotal, 'total' => $total]);

            $invoiceNumber = NumberFormatter::format('INV');
            $invoice = Invoice::create([
                'invoice_number' => $invoiceNumber,
                'booking_id' => $booking->id,
                'customer_id' => $customerId,
                'invoice_date' => today()->toDateString(),
                'due_date' => $end,
                'subtotal' => $subtotal,
                'discount' => (float) ($payload['discount'] ?? 0),
                'deposit' => (float) ($payload['deposit'] ?? 0),
                'tax' => 0,
                'total' => $total,
                'paid' => 0,
                'remaining' => $total,
                'status' => 'UNPAID',
                'notes' => $payload['notes'] ?? null,
            ]);

            $this->audit($user, 'create', 'booking', $booking->id, 'Booking '.$bookingNumber);

            return [
                'booking_id' => $booking->id,
                'booking_number' => $bookingNumber,
                'invoice_id' => $invoice->id,
                'invoice_number' => $invoiceNumber,
                'subtotal' => $subtotal,
                'total' => $total,
            ];
        });
    }

    /**
     * Port dari public.update_booking() — hapus + tulis ulang item, cek paid <= total baru.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function update(?User $user, string $bookingId, array $payload): array
    {
        if (! $user) {
            throw new BusinessException('not_authenticated');
        }

        return DB::transaction(function () use ($user, $bookingId, $payload) {
            $booking = Booking::where('id', $bookingId)->lockForUpdate()->first();

            if (! $booking) {
                throw new BusinessException('booking_not_found');
            }

            if (in_array($booking->status, ['RENTED', 'COMPLETED', 'RETURNED', 'CANCELLED'], true)) {
                throw new BusinessException('booking_locked:'.$booking->status);
            }

            $customerId = $payload['customer_id'] ?? null;
            $start = $payload['start_date'] ?? null;
            $end = $payload['end_date'] ?? null;
            $items = is_array($payload['items'] ?? null) ? $payload['items'] : [];

            if (! $customerId || ! $start || ! $end || $end < $start) {
                throw new BusinessException('invalid_payload');
            }
            if ($items === []) {
                throw new BusinessException('items_required');
            }

            foreach ($items as $item) {
                $productId = $item['product_id'] ?? null;
                $quantity = (int) ($item['quantity'] ?? 1);
                $availability = $this->availability->check($productId, $start, $end);

                if ($availability['available'] < $quantity) {
                    throw new BusinessException(
                        sprintf('not_available:%s:%d', $productId, $availability['available'])
                    );
                }
            }

            $discount = (float) ($payload['discount'] ?? 0);
            $booking->update([
                'customer_id' => $customerId,
                'start_date' => $start,
                'end_date' => $end,
                'event_date' => $payload['event_date'] ?? null,
                'discount' => $discount,
                'deposit' => (float) ($payload['deposit'] ?? 0),
                'notes' => $payload['notes'] ?? null,
            ]);

            BookingItem::where('booking_id', $booking->id)->delete();

            $subtotal = 0;
            foreach ($items as $item) {
                $quantity = max((int) ($item['quantity'] ?? 1), 1);
                $price = (float) ($item['rental_price'] ?? 0);

                BookingItem::create([
                    'booking_id' => $booking->id,
                    'product_id' => $item['product_id'],
                    'inventory_item_id' => $item['inventory_item_id'] ?? null,
                    'quantity' => $quantity,
                    'rental_price' => $price,
                    'subtotal' => $price * $quantity,
                    'notes' => $item['notes'] ?? null,
                ]);

                $subtotal += $price * $quantity;
            }

            $total = max($subtotal - $discount, 0);

            $paid = (float) DB::table('payments')
                ->whereIn('invoice_id', Invoice::where('booking_id', $booking->id)->pluck('id'))
                ->sum('amount');

            if ($paid > $total) {
                throw new BusinessException('paid_exceeds_new_total');
            }

            $booking->update(['subtotal' => $subtotal, 'total' => $total]);

            Invoice::where('booking_id', $booking->id)->update([
                'subtotal' => $subtotal,
                'discount' => $discount,
                'deposit' => (float) ($payload['deposit'] ?? 0),
                'total' => $total,
                'paid' => $paid,
                'remaining' => $total - $paid,
                'status' => match (true) {
                    $total - $paid <= 0 => 'PAID',
                    $paid > 0 => 'PARTIAL',
                    default => 'UNPAID',
                },
            ]);

            $this->audit($user, 'update', 'booking', $booking->id, 'Update booking '.$booking->booking_number);

            return [
                'booking_id' => $booking->id,
                'booking_number' => $booking->booking_number,
                'subtotal' => $subtotal,
                'total' => $total,
            ];
        });
    }

    /**
     * Port dari public.cancel_booking() — status & invoice; payment/DP tetap.
     *
     * @return array<string, mixed>
     */
    public function cancel(?User $user, string $bookingId): array
    {
        if (! $user) {
            throw new BusinessException('not_authenticated');
        }

        return DB::transaction(function () use ($user, $bookingId) {
            $booking = Booking::where('id', $bookingId)->lockForUpdate()->first();

            if (! $booking) {
                throw new BusinessException('booking_not_found');
            }
            if ($booking->status === 'CANCELLED') {
                throw new BusinessException('booking_already_cancelled');
            }
            if (in_array($booking->status, ['RENTED', 'COMPLETED', 'RETURNED'], true)) {
                throw new BusinessException('booking_cannot_be_cancelled:'.$booking->status);
            }

            $booking->update(['status' => 'CANCELLED']);

            Invoice::where('booking_id', $booking->id)
                ->where('status', '!=', 'CANCELLED')
                ->update(['status' => 'CANCELLED', 'remaining' => 0]);

            $this->audit($user, 'cancel', 'booking', $booking->id, 'Cancel booking '.$booking->booking_number);

            return ['booking_id' => $booking->id, 'status' => 'CANCELLED'];
        });
    }

    /**
     * Port dari public.checkout_rental() — booking -> rental, unit -> RENTED.
     *
     * @return array<string, mixed>
     */
    public function checkout(?User $user, string $bookingId, ?string $pickupDate = null): array
    {
        if (! $user) {
            throw new BusinessException('not_authenticated');
        }

        return DB::transaction(function () use ($user, $bookingId, $pickupDate) {
            $booking = Booking::find($bookingId);

            if (! $booking) {
                throw new BusinessException('booking_not_found');
            }
            if ($booking->status === 'RENTED') {
                throw new BusinessException('already_checked_out');
            }

            $rentalNumber = NumberFormatter::format('RN');
            $rental = Rental::create([
                'rental_number' => $rentalNumber,
                'booking_id' => $booking->id,
                'customer_id' => $booking->customer_id,
                'pickup_date' => $pickupDate ?: today()->toDateString(),
                'due_date' => $booking->end_date,
                'status' => 'OUT',
                'subtotal' => $booking->subtotal,
                'deposit' => $booking->deposit,
                'total' => $booking->total,
                'created_by' => $user->id,
            ]);

            foreach ($booking->items as $item) {
                RentalItem::create([
                    'rental_id' => $rental->id,
                    'inventory_item_id' => $item->inventory_item_id,
                    'product_id' => $item->product_id,
                    'rental_price' => $item->rental_price,
                    'condition_out' => 'GOOD',
                ]);

                if ($item->inventory_item_id) {
                    InventoryItem::where('id', $item->inventory_item_id)
                        ->update(['status' => 'RENTED']);

                    StockMovement::create([
                        'product_id' => $item->product_id,
                        'inventory_item_id' => $item->inventory_item_id,
                        'quantity' => -1,
                        'type' => 'RENTAL_OUT',
                        'reference_type' => 'rental',
                        'reference_id' => $rental->id,
                        'user_id' => $user->id,
                        'notes' => 'Rental '.$rentalNumber,
                    ]);
                }
            }

            $booking->update(['status' => 'RENTED']);
            Invoice::where('booking_id', $booking->id)->update(['rental_id' => $rental->id]);

            $this->audit($user, 'create', 'rental', $rental->id, 'Rental '.$rentalNumber);

            return ['rental_id' => $rental->id, 'rental_number' => $rentalNumber];
        });
    }

    /**
     * Pilih unit AVAILABLE yang bebas dari booking/rental yang tumpang tindih.
     */
    private function pickUnit(string $productId, string $start, string $end, array $used): ?string
    {
        $today = today()->toDateString();

        $query = InventoryItem::where('product_id', $productId)
            ->whereNotIn('status', ['DAMAGED', 'LOST', 'MAINTENANCE'])
            ->whereNotIn('id', $used);

        if ($start <= $today) {
            $query->where('status', '!=', 'RENTED');
        }

        $query->whereNotExists(function ($sub) use ($start, $end) {
            $sub->selectRaw('1')
                ->from('booking_items as bi')
                ->join('bookings as b', 'b.id', '=', 'bi.booking_id')
                ->whereColumn('bi.inventory_item_id', 'inventory_items.id')
                ->whereIn('b.status', ['PENDING', 'CONFIRMED', 'READY', 'PAID', 'RENTED'])
                ->where('b.start_date', '<=', $end)
                ->where('b.end_date', '>=', $start);
        });

        $query->whereNotExists(function ($sub) use ($start, $end, $today) {
            $sub->selectRaw('1')
                ->from('rental_items as ri')
                ->join('rentals as r', 'r.id', '=', 'ri.rental_id')
                ->whereColumn('ri.inventory_item_id', 'inventory_items.id')
                ->whereIn('r.status', ['READY', 'BOOKED', 'OUT', 'ACTIVE', 'OVERDUE', 'LATE'])
                ->whereNull('r.actual_return_date')
                ->where('r.pickup_date', '<=', $end)
                ->whereRaw('GREATEST(COALESCE(r.due_date, r.pickup_date), ?) >= ?', [$today, $start]);
        });

        return $query->orderBy('sku')->value('id');
    }

    private function audit(User $user, string $action, string $entityType, string $entityId, string $description): void
    {
        AuditLog::create([
            'user_id' => $user->id,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'description' => $description,
        ]);
    }
}
