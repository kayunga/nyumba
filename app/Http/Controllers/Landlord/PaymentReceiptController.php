<?php

namespace App\Http\Controllers\Landlord;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PaymentReceiptController extends Controller
{
    public function __invoke(Request $request, Payment $payment): Response
    {
        abort_unless($payment->user_id === $request->user()->id || $request->user()->role->value === 'admin', 403);

        return Inertia::render('landlord/receipt', [
            'payment' => [
                'receipt_number' => $payment->receipt_number,
                'amount' => $payment->amount,
                'currency' => $payment->currency,
                'purpose' => $payment->purpose,
                'status' => $payment->status->value,
                'provider' => $payment->provider,
                'provider_reference' => $payment->provider_reference,
                'paid_at' => $payment->paid_at?->toIso8601String(),
                'refunded_at' => $payment->refunded_at?->toIso8601String(),
            ],
        ]);
    }
}
