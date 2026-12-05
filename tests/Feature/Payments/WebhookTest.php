<?php

use App\Enums\PaymentStatus;
use App\Models\AuditLog;
use App\Models\Payment;
use App\Models\User;

function paidPayment(array $attrs = []): Payment
{
    return Payment::create(array_merge([
        'user_id' => User::factory()->create()->id,
        'provider' => 'fake', 'provider_reference' => 'ref_'.uniqid(), 'receipt_number' => 'R'.uniqid(),
        'amount' => 150, 'currency' => 'ZMW', 'purpose' => 'verification_fee', 'status' => PaymentStatus::Pending,
    ], $attrs));
}

function postWebhook(array $body, ?string $secret = 'test-secret')
{
    $payload = json_encode($body);
    $signature = hash_hmac('sha256', $payload, $secret ?? config('payments.webhook_secret'));

    return test()->call('POST', route('webhooks.payments', ['provider' => 'fake']), [], [], [], [
        'HTTP_X-Payment-Signature' => $signature,
        'CONTENT_TYPE' => 'application/json',
    ], $payload);
}

beforeEach(fn () => config(['payments.webhook_secret' => 'test-secret']));

test('unsigned or badly signed webhooks are rejected', function () {
    $payment = paidPayment(['provider_reference' => 'ref1']);

    test()->call('POST', route('webhooks.payments', ['provider' => 'fake']), [], [], [], ['CONTENT_TYPE' => 'application/json'], json_encode(['provider_reference' => 'ref1', 'status' => 'paid']))
        ->assertStatus(400);

    expect($payment->refresh()->status)->toBe(PaymentStatus::Pending);
});

test('a valid paid webhook marks the payment paid exactly once', function () {
    $payment = paidPayment(['provider_reference' => 'ref2']);

    postWebhook(['provider_reference' => 'ref2', 'status' => 'paid'])->assertOk()->assertJson(['received' => true, 'known' => true]);
    postWebhook(['provider_reference' => 'ref2', 'status' => 'paid'])->assertOk(); // replay

    expect($payment->refresh()->status)->toBe(PaymentStatus::Paid);
    expect(AuditLog::where('action', 'payment.webhook.paid')->count())->toBe(1); // no duplicate side effects
});

test('unknown references are acknowledged but no-op', function () {
    postWebhook(['provider_reference' => 'nope', 'status' => 'paid'])->assertOk()->assertJson(['known' => false]);
});

test('a paid payment cannot regress to failed by webhook', function () {
    $payment = paidPayment(['provider_reference' => 'ref3', 'status' => PaymentStatus::Paid, 'paid_at' => now()]);

    postWebhook(['provider_reference' => 'ref3', 'status' => 'failed'])->assertOk();

    expect($payment->refresh()->status)->toBe(PaymentStatus::Paid);
});
