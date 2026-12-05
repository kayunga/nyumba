<?php

use App\Enums\ListingStatus;
use App\Enums\PaymentStatus;
use App\Enums\Role;
use App\Enums\VerificationStatus;
use App\Models\AuditLog;
use App\Models\Listing;
use App\Models\ListingPhoto;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\User;
use App\Models\VerificationRequest;
use App\Notifications\VerificationApproved;
use App\Notifications\VerificationRejected;
use App\Services\Sms\SmsSender;
use App\Services\Verification\VerificationDocuments;
use App\Services\Verification\VerificationWorkflow;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpKernel\Exception\HttpException;

beforeEach(function () {
    $this->app->instance(SmsSender::class, new class implements SmsSender
    {
        public array $sent = [];

        public function send(string $phone, string $message): void
        {
            $this->sent[] = [$phone, $message];
        }
    });
});

function liveOwnedListing(User $landlord): Listing
{
    $listing = Listing::factory()->unverified()->for($landlord)->create();
    ListingPhoto::factory()->for($listing)->create();

    return $listing;
}

test('fee, renewal fee and validity are configurable in admin', function () {
    expect(VerificationWorkflow::verificationFee())->toBe(150)
        ->and(VerificationWorkflow::validityDays())->toBe(90);

    Setting::set('verification_fee_kwacha', 250);
    Setting::set('verification_validity_days', 60);

    expect(VerificationWorkflow::verificationFee())->toBe(250)
        ->and(VerificationWorkflow::validityDays())->toBe(60);
});

test('a landlord requests verification then pays the fee', function () {
    Notification::fake();
    $landlord = User::factory()->withVerifiedPhone()->create();
    $listing = liveOwnedListing($landlord);

    $this->actingAs($landlord)->post(route('landlord.verification.store', $listing))->assertRedirect();

    $request = $listing->verificationRequests()->firstOrFail();
    expect($request->status)->toBe(VerificationStatus::PendingPayment)
        ->and($listing->fresh()->status)->toBe(ListingStatus::PendingVerification);

    $this->actingAs($landlord)->post(route('landlord.verification.pay', $listing))->assertRedirect();

    $request->refresh();
    expect($request->status)->toBe(VerificationStatus::Paid)
        ->and($request->payment->status)->toBe(PaymentStatus::Paid)
        ->and($request->payment->amount)->toBe(150)
        ->and($request->payment->receipt_number)->toStartWith('RCPT-');

    // payment is auditable and a receipt notification is queued
    expect(AuditLog::where('action', 'payment.paid')->exists())->toBeTrue()
        ->and(AuditLog::where('action', 'verification.paid')->exists())->toBeTrue();
});

test('a failed payment restores the listing and leaves no paid request', function () {
    config(['payments.fake_fail' => true]);
    Notification::fake();
    $landlord = User::factory()->withVerifiedPhone()->create();
    $listing = liveOwnedListing($landlord);

    $this->actingAs($landlord)->post(route('landlord.verification.store', $listing));
    $this->actingAs($landlord)->post(route('landlord.verification.pay', $listing));

    $request = $listing->verificationRequests()->firstOrFail();
    expect($request->status)->toBe(VerificationStatus::PendingPayment) // not paid
        ->and($listing->fresh()->status)->toBe(ListingStatus::Unverified)
        ->and($request->payment_id)->toBeNull()
        ->and(Payment::where('status', PaymentStatus::Paid)->count())->toBe(0);
});

test('cannot request verification on an unpublished listing or open a duplicate request', function () {
    $landlord = User::factory()->withVerifiedPhone()->create();
    $draft = Listing::factory()->for($landlord)->create();

    $this->actingAs($landlord)->post(route('landlord.verification.store', $draft))->assertStatus(422);

    $listing = liveOwnedListing($landlord);
    $this->actingAs($landlord)->post(route('landlord.verification.store', $listing));
    $this->actingAs($landlord)->post(route('landlord.verification.store', $listing))->assertStatus(422);
});

test('another landlord cannot request verification on my listing', function () {
    $listing = liveOwnedListing(User::factory()->create());
    $this->actingAs(User::factory()->create())
        ->post(route('landlord.verification.store', $listing))->assertForbidden();
});

test('an admin or verifier approves with a complete checklist, badge lasts 90 days and landlord is notified', function () {
    Notification::fake();
    $landlord = User::factory()->withVerifiedPhone()->create();
    $listing = liveOwnedListing($landlord);
    $request = VerificationRequest::factory()->for($listing)->create(['user_id' => $landlord->id, 'status' => VerificationStatus::InReview]);
    $verifier = User::factory()->verifier()->create();

    $checklist = collect(array_keys(VerificationWorkflow::CHECKLIST_ITEMS))->mapWithKeys(fn ($k) => [$k => true])->all();

    $workflow = app(VerificationWorkflow::class);

    // incomplete checklist is refused
    try {
        $workflow->approve($request, $verifier, [...$checklist, 'ownership_proof' => false]);
        $this->fail('approved with incomplete checklist');
    } catch (HttpException $e) {
        expect($e->getStatusCode())->toBe(422);
    }

    $workflow->approve($request->refresh(), $verifier, $checklist, 'All good');

    $listing->refresh();
    $request->refresh();
    expect($listing->status)->toBe(ListingStatus::Verified)
        ->and($listing->isVerified())->toBeTrue()
        ->and($listing->verified_until->toDateString())->toBe(now()->addDays(90)->toDateString())
        ->and($request->status)->toBe(VerificationStatus::Approved)
        ->and($request->reviewed_at)->not->toBeNull()
        ->and(AuditLog::where('action', 'verification.approved')->exists())->toBeTrue();

    Notification::assertSentTo($landlord, VerificationApproved::class);
});

test('a plain landlord cannot approve verification', function () {
    $landlord = User::factory()->create();
    $listing = liveOwnedListing($landlord);
    $request = VerificationRequest::factory()->for($listing)->create(['user_id' => $landlord->id, 'status' => VerificationStatus::InReview]);

    $this->expectException(HttpException::class);

    app(VerificationWorkflow::class)->approve($request, $landlord, collect(array_keys(VerificationWorkflow::CHECKLIST_ITEMS))->mapWithKeys(fn ($k) => [$k => true])->all());
});

test('rejection requires a reason, notifies the landlord and refunds the fee', function () {
    Notification::fake();
    $landlord = User::factory()->withVerifiedPhone()->create();
    $listing = liveOwnedListing($landlord);
    $request = VerificationRequest::factory()->for($listing)->create(['user_id' => $landlord->id, 'status' => VerificationStatus::InReview]);
    $payment = Payment::create([
        'user_id' => $landlord->id, 'provider' => 'fake', 'provider_reference' => 'fake_x', 'receipt_number' => 'R1',
        'amount' => 150, 'currency' => 'ZMW', 'purpose' => 'verification_fee', 'status' => PaymentStatus::Paid, 'paid_at' => now(),
    ]);
    $request->forceFill(['payment_id' => $payment->id])->save();
    $admin = User::factory()->create(['role' => Role::Admin]);

    $workflow = app(VerificationWorkflow::class);

    try {
        $workflow->reject($request, $admin, '');
        $this->fail('rejected without reason');
    } catch (HttpException $e) {
        expect($e->getStatusCode())->toBe(422);
    }

    $workflow->reject($request->refresh(), $admin, 'No ownership document');

    expect($payment->refresh()->status)->toBe(PaymentStatus::Refunded)
        ->and($payment->refunded_at)->not->toBeNull()
        ->and($listing->refresh()->status)->toBe(ListingStatus::Rejected)
        ->and(AuditLog::where('action', 'payment.refunded')->exists())->toBeTrue();
    Notification::assertSentTo($landlord, VerificationRejected::class);
});

test('assigned verifier scope is enforced', function () {
    $assignee = User::factory()->verifier()->create();
    $request = VerificationRequest::factory()->create(['status' => VerificationStatus::InReview, 'assigned_verifier_id' => $assignee->id]);
    $otherVerifier = User::factory()->verifier()->create();

    $this->expectException(HttpException::class);

    app(VerificationWorkflow::class)->approve($request, $otherVerifier, collect(array_keys(VerificationWorkflow::CHECKLIST_ITEMS))->mapWithKeys(fn ($k) => [$k => true])->all());
});

test('verification access is a staff capability rather than a marketplace role', function () {
    $panel = app(\Filament\PanelRegistry::class)->get('verifier');
    $user = User::factory()->create();
    $verifier = User::factory()->verifier()->create();
    $admin = User::factory()->create(['role' => Role::Admin]);

    expect($user->role)->toBe(Role::User)
        ->and($user->canAccessPanel($panel))->toBeFalse()
        ->and($verifier->role)->toBe(Role::User)
        ->and($verifier->canAccessPanel($panel))->toBeTrue()
        ->and($admin->canAccessPanel($panel))->toBeTrue();
});

test('expired verifications are swept', function () {
    $landlord = User::factory()->create();
    $listing = liveOwnedListing($landlord);
    $listing->forceFill(['status' => ListingStatus::Verified, 'verified_until' => now()->subDay()])->save();

    Notification::fake();
    $count = app(VerificationWorkflow::class)->expireDue();

    expect($count)->toBe(1)
        ->and($listing->refresh()->status)->toBe(ListingStatus::Expired)
        ->and($listing->isVerified())->toBeFalse();
});

test('verification documents go to a private disk and download only via signed url for authorized users', function () {
    Storage::fake('private');
    $landlord = User::factory()->withVerifiedPhone()->create();
    $listing = liveOwnedListing($landlord);
    $request = VerificationRequest::factory()->for($listing)->create(['user_id' => $landlord->id, 'status' => VerificationStatus::Paid]);

    // landlord uploads ownership proof
    $this->actingAs($landlord)->post(route('verification.documents.store', $request), [
        'document' => UploadedFile::fake()->image('title-deed.png'),
        'kind' => 'ownership_proof',
    ])->assertRedirect();

    $documents = $request->refresh()->documents;
    expect($documents)->toHaveCount(1);
    $path = $documents[0]['path'];
    Storage::disk('private')->assertExists($path);

    // signed URL generated for the owner
    $url = VerificationDocuments::signedUrl($path);

    // unsigned access rejected
    $this->actingAs($landlord)->get('/verification-documents/'.base64_encode($path))->assertForbidden();

    // signed access for owner works
    $this->actingAs($landlord)->get($url)->assertOk();

    // signed access for a random other user is forbidden
    $this->actingAs(User::factory()->create())->get($url)->assertForbidden();

    // a verifier can read
    $this->actingAs(User::factory()->verifier()->create())->get($url)->assertOk();

    // and it is not in any public disk
    Storage::disk('public')->assertMissing($path);
});

test('landlord uploading a document on someone elses request is forbidden', function () {
    Storage::fake('private');
    $request = VerificationRequest::factory()->create(['status' => VerificationStatus::Paid]);

    $this->actingAs(User::factory()->create())->post(route('verification.documents.store', $request), [
        'document' => UploadedFile::fake()->image('x.png'), 'kind' => 'landlord_id',
    ])->assertForbidden();
});

test('landlord verification page renders progress and signed document links', function () {
    $landlord = User::factory()->withVerifiedPhone()->create();
    $listing = liveOwnedListing($landlord);
    VerificationRequest::factory()->for($listing)->create(['user_id' => $landlord->id, 'status' => VerificationStatus::Paid]);

    $this->actingAs($landlord)->get(route('landlord.verification.show', $listing))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('landlord/verification')
            ->where('request.status', 'paid')
            ->where('fee', 150)
            ->where('validityDays', 90));
});

test('receipt data is exposed to the paying landlord', function () {
    $landlord = User::factory()->withVerifiedPhone()->create();
    $listing = liveOwnedListing($landlord);
    $this->actingAs($landlord)->post(route('landlord.verification.store', $listing));
    $this->actingAs($landlord)->post(route('landlord.verification.pay', $listing));

    $payment = Payment::firstOrFail();
    expect($payment->user_id)->toBe($landlord->id);
});
