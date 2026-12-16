<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function __construct(private readonly PaymentService $payments) {}

    /**
     * POST /api/payments — port add_payment
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'invoice_id' => ['nullable', 'string'],
            'amount' => ['nullable', 'numeric'],
            'payment_method' => ['nullable', 'string', 'in:CASH,TRANSFER,QRIS,DEBIT,CREDIT,OTHER'],
            'payment_type' => ['nullable', 'string', 'in:DEPOSIT,DP,PARTIAL,FULL,REFUND,PENALTY'],
            'reference_number' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
        ]);

        return response()->json(
            $this->payments->add($request->user(), $request->all()),
            201
        );
    }

    /**
     * GET /api/payments — customer(id,name) + invoice(id,invoice_number)
     */
    public function index(): JsonResponse
    {
        $payments = Payment::with(['customer:id,name', 'invoice:id,invoice_number'])
            ->orderByDesc('created_at')
            ->get();

        return response()->json($payments);
    }
}
