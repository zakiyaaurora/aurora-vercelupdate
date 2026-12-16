<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\CustomerRequest;
use App\Models\User;
use App\Support\NumberFormatter;
use Illuminate\Support\Facades\DB;

class CustomerRequestService
{
    /**
     * Port dari public.submit_customer_request() (anon).
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function submit(array $payload): array
    {
        $name = trim($payload['name'] ?? '');
        $phone = trim($payload['phone'] ?? '');
        $productId = $payload['product_id'] ?? null;
        $start = $payload['rental_start_date'] ?? null;
        $end = $payload['rental_end_date'] ?? null;

        if ($name === '') {
            throw new BusinessException('name_required');
        }
        if ($phone === '') {
            throw new BusinessException('phone_required');
        }
        if (! $productId) {
            throw new BusinessException('product_required');
        }
        if (! $start || ! $end || $end < $start) {
            throw new BusinessException('invalid_dates');
        }
        if (empty($payload['terms_accepted'])) {
            throw new BusinessException('terms_required');
        }

        $request = CustomerRequest::create([
            'name' => $name,
            'phone' => $phone,
            'whatsapp' => trim($payload['whatsapp'] ?? '') ?: null,
            'email' => trim($payload['email'] ?? '') ?: null,
            'address' => trim($payload['address'] ?? '') ?: null,
            'city' => trim($payload['city'] ?? '') ?: null,
            'province' => trim($payload['province'] ?? '') ?: null,
            'postal_code' => trim($payload['postal_code'] ?? '') ?: null,
            'product_id' => $productId,
            'rental_start_date' => $start,
            'rental_end_date' => $end,
            'event_date' => $payload['event_date'] ?? null,
            'fulfillment_method' => $payload['fulfillment_method'] ?? 'PICKUP',
            'fitting_method' => $payload['fitting_method'] ?? null,
            'fitting_date' => $payload['fitting_date'] ?? null,
            'fitting_time' => $payload['fitting_time'] ?? null,
            'notes' => trim($payload['notes'] ?? '') ?: null,
            'terms_accepted' => true,
            'status' => 'PENDING',
        ]);

        return [
            'success' => true,
            'id' => $request->id,
            'message' => 'Pengajuan berhasil dikirim. Silakan tunggu konfirmasi admin.',
        ];
    }

    /**
     * Port dari public.admin_list_customer_requests().
     *
     * @return array<int, array<string, mixed>>
     */
    public function list(?string $status): array
    {
        return CustomerRequest::query()
            ->when($status, fn ($query, $value) => $query->where('status', $value))
            ->with('product:id,name,photo_url')
            ->orderByDesc('created_at')
            ->limit(500)
            ->get()
            ->map(function (CustomerRequest $request) {
                $row = $request->toArray();
                $row['product_name'] = $request->product?->name;
                $row['product_photo'] = $request->product?->photo_url;
                unset($row['product']);

                return $row;
            })
            ->values()
            ->all();
    }

    /**
     * Port dari public.admin_process_customer_request() (OWNER/ADMIN).
     *
     * @return array<string, mixed>
     */
    public function process(?User $user, string $requestId, string $action, ?string $rejectionReason = null): array
    {
        $role = $user?->profile?->role;

        if (! $user || ! $role || ! in_array($role, ['OWNER', 'ADMIN'], true) || $user->profile?->status !== 'ACTIVE') {
            throw new BusinessException('not_authorized');
        }

        return DB::transaction(function () use ($user, $requestId, $action, $rejectionReason) {
            $request = CustomerRequest::where('id', $requestId)->lockForUpdate()->first();

            if (! $request) {
                throw new BusinessException('request_not_found');
            }
            if ($request->status !== 'PENDING') {
                throw new BusinessException('request_already_processed');
            }

            if (strtoupper($action) === 'REJECT') {
                $reason = trim($rejectionReason ?? '');
                $request->update([
                    'status' => 'REJECTED',
                    'rejection_reason' => $reason !== '' ? $reason : 'Ditolak oleh admin',
                    'processed_by' => $user->id,
                    'processed_at' => now(),
                ]);

                return ['success' => true, 'status' => 'REJECTED'];
            }

            if (strtoupper($action) === 'APPROVE') {
                $customer = Customer::query()
                    ->where('phone', $request->phone)
                    ->orWhere(fn ($query) => $request->email
                        ? $query->where('email', $request->email)
                        : $query->whereRaw('1 = 0'))
                    ->orderBy('created_at')
                    ->first();

                if (! $customer) {
                    $customer = Customer::create([
                        'customer_code' => NumberFormatter::format('CST'),
                        'name' => $request->name,
                        'phone' => $request->phone,
                        'whatsapp' => $request->whatsapp ?? $request->phone,
                        'email' => $request->email,
                        'address' => $request->address,
                        'notes' => 'Dibuat dari customer request',
                    ]);
                }

                $request->update([
                    'status' => 'APPROVED',
                    'processed_by' => $user->id,
                    'processed_at' => now(),
                ]);

                AuditLog::create([
                    'user_id' => $user->id,
                    'action' => 'approve',
                    'entity_type' => 'customer_request',
                    'entity_id' => $request->id,
                    'description' => 'Approve request '.$request->name,
                ]);

                return ['success' => true, 'status' => 'APPROVED', 'customer_id' => $customer->id];
            }

            throw new BusinessException('invalid_action');
        });
    }
}
