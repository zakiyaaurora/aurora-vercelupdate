<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\InventoryItem;
use App\Models\Invoice;
use App\Models\Rental;
use App\Models\RentalItem;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RentalService
{
    /**
     * Port dari public.return_rental() — telat/rusak/hilang + stok + invoice.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function returnRental(?User $user, array $payload): array
    {
        if (! $user) {
            throw new BusinessException('not_authenticated');
        }

        $rentalId = $payload['rental_id'] ?? null;

        return DB::transaction(function () use ($user, $payload, $rentalId) {
            $rental = Rental::where('id', $rentalId)->lockForUpdate()->first();

            if (! $rental) {
                throw new BusinessException('rental_not_found');
            }

            $actualReturn = $payload['actual_return_date'] ?: today()->toDateString();
            $lateFee = (float) ($payload['late_fee'] ?? 0);
            $items = is_array($payload['items'] ?? null) ? $payload['items'] : [];
            $damage = 0;
            $lost = 0;

            foreach ($items as $item) {
                $rentalItemId = $item['rental_item_id'] ?? null;
                $damageFee = (float) ($item['damage_fee'] ?? 0);
                $lostFee = (float) ($item['lost_fee'] ?? 0);

                RentalItem::where('id', $rentalItemId)->update([
                    'condition_return' => $item['condition_return'] ?? null,
                    'damage_fee' => $damageFee,
                    'lost_fee' => $lostFee,
                    'notes' => $item['notes'] ?? null,
                ]);

                $damage += $damageFee;
                $lost += $lostFee;

                $inventoryId = $item['inventory_item_id'] ?? null;
                if ($inventoryId) {
                    $inventoryStatus = $item['inventory_status'] ?? 'AVAILABLE';
                    $newStatus = match ($inventoryStatus) {
                        'DAMAGED' => 'DAMAGED',
                        'LOST' => 'LOST',
                        'MAINTENANCE' => 'MAINTENANCE',
                        default => 'AVAILABLE',
                    };

                    InventoryItem::where('id', $inventoryId)->update([
                        'status' => $newStatus,
                        'condition' => $item['condition_return'] ?? 'GOOD',
                    ]);

                    $rentalItem = RentalItem::find($rentalItemId);

                    StockMovement::create([
                        'product_id' => $rentalItem?->product_id,
                        'inventory_item_id' => $inventoryId,
                        'quantity' => 1,
                        'type' => match ($inventoryStatus) {
                            'DAMAGED' => 'DAMAGE',
                            'LOST' => 'LOST',
                            'MAINTENANCE' => 'MAINTENANCE',
                            default => 'RENTAL_RETURN',
                        },
                        'reference_type' => 'rental',
                        'reference_id' => $rental->id,
                        'user_id' => $user->id,
                        'notes' => 'Return rental',
                    ]);
                }
            }

            $extra = $lateFee + $damage + $lost;

            $rental->update([
                'status' => 'RETURNED',
                'actual_return_date' => $actualReturn,
                'late_fee' => $lateFee,
                'damage_fee' => $damage,
                'lost_fee' => $lost,
                'total' => $rental->total + $extra,
                'notes' => $payload['notes'] ?? $rental->notes,
            ]);

            if ($rental->booking_id) {
                Booking::where('id', $rental->booking_id)->update(['status' => 'RETURNED']);
            }

            $invoice = Invoice::query()
                ->where('rental_id', $rental->id)
                ->when($rental->booking_id, fn ($query) => $query->orWhere('booking_id', $rental->booking_id))
                ->first();

            if ($invoice && $extra > 0) {
                $newRemaining = $invoice->remaining + $extra;

                $invoice->update([
                    'total' => $invoice->total + $extra,
                    'remaining' => $newRemaining,
                    'status' => match (true) {
                        $newRemaining <= 0 => 'PAID',
                        $invoice->paid > 0 => 'PARTIAL',
                        default => 'UNPAID',
                    },
                ]);
            }

            $this->audit($user, 'return', 'rental', $rental->id, 'Return rental '.($rental->rental_number ?? ''));

            return [
                'rental_id' => $rental->id,
                'late_fee' => $lateFee,
                'damage_fee' => $damage,
                'lost_fee' => $lost,
                'extra' => $extra,
            ];
        });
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
