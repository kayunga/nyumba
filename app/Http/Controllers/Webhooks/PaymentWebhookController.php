<?php

namespace App\Http\Controllers\Webhooks;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Services\Payments\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentWebhookController extends Controller
{
    public function __construct(private readonly PaymentService $payments) {}

    public function __invoke(Request $request, string $provider): JsonResponse
    {
        // Verify the signature; unsigned webhooks are rejected. Replays are idempotent no-ops.
        $secret = config('payments.webhook_secret');
        $signature = $request->header('X-Payment-Signature', '');
        $expected = hash_hmac('sha256', $request->getContent(), $secret);

        if ($secret === '' || ! hash_equals($expected, $signature)) {
            return response()->json(['message' => 'Invalid signature'], 400);
        }

        $status = match ($request->input('status')) {
            'paid', 'success', 'completed' => PaymentStatus::Paid,
            'refunded' => PaymentStatus::Refunded,
            default => PaymentStatus::Failed,
        };

        $reference = (string) $request->input('provider_reference', $request->input('reference', ''));

        $payment = $this->payments->applyWebhook($reference, $status, [
            'webhook_provider' => $provider,
            'event' => $request->input('event'),
        ]);

        return response()->json(['received' => true, 'known' => $payment !== null]);
    }
}
