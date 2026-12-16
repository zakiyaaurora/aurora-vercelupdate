<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Rental;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    /**
     * GET /api/customers — select * order created_at desc
     */
    public function index(): JsonResponse
    {
        return response()->json(Customer::orderByDesc('created_at')->get());
    }

    /**
     * GET /api/customers/{id}
     */
    public function show(string $id): JsonResponse
    {
        return response()->json(Customer::findOrFail($id));
    }

    /**
     * POST /api/customers
     */
    public function store(Request $request): JsonResponse
    {
        $customer = Customer::create($this->validated($request));

        return response()->json($customer, 201);
    }

    /**
     * PUT /api/customers/{id}
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $customer = Customer::findOrFail($id);
        $customer->update($this->validated($request, update: true));

        return response()->json($customer->fresh());
    }

    /**
     * DELETE /api/customers/{id}
     */
    public function destroy(string $id): JsonResponse
    {
        Customer::findOrFail($id)->delete();

        return response()->json(['success' => true]);
    }

    /**
     * GET /api/customers/{id}/history — 4 tabel terpisah (rantai frontend tetap sama)
     *
     * @return array{bookings: array<int, mixed>, rentals: array<int, mixed>, payments: array<int, mixed>, invoices: array<int, mixed>}
     */
    public function history(string $id): JsonResponse
    {
        Customer::findOrFail($id);

        return response()->json([
            'bookings' => Booking::where('customer_id', $id)->orderByDesc('created_at')->get(),
            'rentals' => Rental::where('customer_id', $id)->orderByDesc('created_at')->get(),
            'payments' => Payment::where('customer_id', $id)->orderByDesc('created_at')->get(),
            'invoices' => Invoice::where('customer_id', $id)->orderByDesc('created_at')->get(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, bool $update = false): array
    {
        $required = $update ? ['sometimes'] : ['required'];

        return $request->validate([
            'name' => [...$required, 'string', 'max:255'],
            'customer_code' => ['nullable', 'string', 'max:64'],
            'phone' => ['nullable', 'string', 'max:32'],
            'whatsapp' => ['nullable', 'string', 'max:32'],
            'email' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string'],
            'birth_date' => ['nullable', 'date'],
            'gender' => ['nullable', 'string', 'max:16'],
            'notes' => ['nullable', 'string'],
            'lingkar_dada' => ['nullable', 'numeric'],
            'lingkar_perut' => ['nullable', 'numeric'],
            'lingkar_lengan' => ['nullable', 'numeric'],
            'lingkar_ketiak' => ['nullable', 'numeric'],
            'tinggi_badan' => ['nullable', 'numeric'],
            'berat_badan' => ['nullable', 'numeric'],
            'panjang_badan' => ['nullable', 'numeric'],
            'panjang_lengan' => ['nullable', 'numeric'],
            'measurement_notes' => ['nullable', 'string'],
        ]);
    }
}
