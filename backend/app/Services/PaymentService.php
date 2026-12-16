<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\AuditLog;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use App\Support\NumberFormatter;
use Illuminate\Support\Facades\DB;

class PaymentService
{
    /**
     * Port dari public.add_payment() — recompute paid/remaining/status.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function add(?User $user, array $payload): array
    {
        $invoiceId = $payload['invoice_id'] ?? null;
        $amount = (float) ($payload['amount'] ?? 0);

        if (! $invoiceId) {
            throw new BusinessException('invoice_required');
        }
        if ($amount <= 0) {
            throw new BusinessException('invalid_amount');
        }

        return DB::transaction(function () use ($user, $payload, $invoiceId, $amount) {
            $invoice = Invoice::find($invoiceId);

            if (! $invoice) {
                throw new BusinessException('invoice_not_found');
            }

            $paymentNumber = NumberFormatter::format('PAY');

            $payment = Payment::create([
                'payment_number' => $paymentNumber,
                'invoice_id' => $invoice->id,
                'booking_id' => $invoice->booking_id,
                'rental_id' => $invoice->rental_id,
                'customer_id' => $invoice->customer_id,
                'amount' => $amount,
                'payment_method' => $payload['payment_method'] ?? 'CASH',
                'payment_type' => $payload['payment_type'] ?? 'PARTIAL',
                'payment_date' => today()->toDateString(),
                'reference_number' => $payload['reference_number'] ?? null,
                'notes' => $payload['notes'] ?? null,
                'created_by' => $user?->id,
            ]);

            $paid = (float) Payment::where('invoice_id', $invoice->id)->sum('amount');
            $remaining = $invoice->total - $paid;
            $status = match (true) {
                $remaining <= 0 => 'PAID',
                $paid > 0 => 'PARTIAL',
                default => 'UNPAID',
            };

            $invoice->update(['paid' => $paid, 'remaining' => $remaining, 'status' => $status]);

            if ($user) {
                AuditLog::create([
                    'user_id' => $user->id,
                    'action' => 'payment',
                    'entity_type' => 'invoice',
                    'entity_id' => $invoice->id,
                    'description' => 'Payment '.$paymentNumber,
                ]);
            }

            return [
                'payment_id' => $payment->id,
                'payment_number' => $paymentNumber,
                'paid' => $paid,
                'remaining' => $remaining,
                'status' => $status,
            ];
        });
    }
}
