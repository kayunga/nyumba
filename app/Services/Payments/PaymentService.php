<?php

namespace App\Services\Payments;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Models\User;
use App\Notifications\PaymentReceipt;
use App\Notifications\PaymentRefunded;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PaymentService
{
    public function __construct(private readonly PaymentGateway $gateway) {}

    /**
     * Charge for a purpose inside a database transaction. Amount is in whole Kwacha.
     */
    public function charge(
        User $payer,
        int $amountKwacha,
        string $purpose,
        ?int $listingId = null,
        ?int $verificationRequestId = null,
    ): Payment {
        return DB::transaction(function () use ($payer, $amountKwacha, $purpose, $listingId, $verificationRequestId) {
            $payment = Payment::create([
                'user_id' => $payer->id,
                'listing_id' => $listingId,
                'verification_request_id' => $verificationRequestId,
                'provider' => config('payments.provider'),
                'provider_reference' => 'pending_'.Str::uuid()->toString(),
                'receipt_number' => $this->receiptNumber(),
                'amount' => $amountKwacha,
                'currency' => 'ZMW',
                'purpose' => $purpose,
                'status' => PaymentStatus::Pending,
            ]);

            $result = $this->gateway->charge([
                'amount' => $amountKwacha * 100,
                'currency' => 'ZMW',
                'reference' => $payment->provider_reference,
                'customer_phone' => $payer->phone,
                'description' => $purpose,
            ]);

            $payment->update([
                'provider_reference' => $result->providerReference,
                'status' => $result->success ? PaymentStatus::Paid : PaymentStatus::Failed,
                // receipt dispatched below after commit
                'paid_at' => $result->success ? now() : null,
            ]);

            AuditLogger::log($result->success ? 'payment.paid' : 'payment.failed', $payment, ['purpose' => $purpose, 'amount' => $amountKwacha]);

            $fresh = $payment->refresh();

            if ($result->success) {
                $payer->notify(new PaymentReceipt($fresh));
            }

            return $fresh;
        });
    }

    /**
     * Refund a paid payment. Safe to call twice; an already-refunded payment is returned unchanged.
     */
    public function refund(Payment $payment, string $reason): Payment
    {
        return DB::transaction(function () use ($payment, $reason) {
            $locked = Payment::whereKey($payment->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status !== PaymentStatus::Paid) {
                return $locked;
            }

            $result = $this->gateway->refund($locked->provider_reference, $locked->amount * 100);

            if ($result->success) {
                $locked->update(['status' => PaymentStatus::Refunded, 'refunded_at' => now()]);
                $locked->user->notify(new PaymentRefunded($locked->refresh()));
                AuditLogger::log('payment.refunded', $locked, ['reason' => $reason, 'amount' => $locked->amount]);
            }

            return $locked->refresh();
        });
    }

    /**
     * Idempotently apply a webhook event for a payment reference.
     * Returns null if the payment is unknown; otherwise the (possibly unchanged) payment.
     */
    /**
     * @param  array<string, mixed>  $metadata
     */
    public function applyWebhook(string $providerReference, PaymentStatus $status, array $metadata = []): ?Payment
    {
        return DB::transaction(function () use ($providerReference, $status, $metadata) {
            $payment = Payment::where('provider_reference', $providerReference)->lockForUpdate()->first();

            if ($payment === null) {
                return null;
            }

            $target = match ($status) {
                PaymentStatus::Paid => PaymentStatus::Paid,
                PaymentStatus::Failed => PaymentStatus::Failed,
                PaymentStatus::Refunded => PaymentStatus::Refunded,
                default => null,
            };

            if ($target === null || $payment->status === $target) {
                return $payment; // already applied; replays are no-ops
            }

            // Never regress a terminal state.
            if (in_array($payment->status, [PaymentStatus::Paid, PaymentStatus::Refunded], true) && $target === PaymentStatus::Failed) {
                return $payment;
            }

            $payment->update([
                'status' => $target,
                'paid_at' => $target === PaymentStatus::Paid ? ($payment->paid_at ?? now()) : $payment->paid_at,
                'refunded_at' => $target === PaymentStatus::Refunded ? ($payment->refunded_at ?? now()) : $payment->refunded_at,
                'metadata' => array_merge($payment->metadata ?? [], $metadata),
            ]);

            AuditLogger::log('payment.webhook.'.$target->value, $payment);

            return $payment->refresh();
        });
    }

    private function receiptNumber(): string
    {
        return 'RCPT-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));
    }
}
