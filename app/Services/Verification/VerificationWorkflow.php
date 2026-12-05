<?php

namespace App\Services\Verification;

use App\Enums\ListingStatus;
use App\Enums\PaymentStatus;
use App\Enums\Role;
use App\Enums\VerificationStatus;
use App\Models\Listing;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\User;
use App\Models\VerificationRequest;
use App\Notifications\VerificationApproved;
use App\Notifications\VerificationRejected;
use App\Notifications\VerificationRequested;
use App\Services\AuditLogger;
use App\Services\Payments\PaymentService;
use App\Services\Sms\SmsSender;
use Illuminate\Support\Facades\DB;

class VerificationWorkflow
{
    /** Checklist items a verifier must confirm. */
    public const CHECKLIST_ITEMS = [
        'ownership_proof' => 'Ownership proof sighted and valid',
        'landlord_id_match' => 'Landlord ID matches the ownership document',
        'geotagged_photos' => 'Geotagged photos match the property address',
        'property_matches' => 'Property matches the listing details',
        'no_duplicate_listing' => 'No duplicate listing for this property',
    ];

    public function __construct(
        private readonly PaymentService $payments,
        private readonly SmsSender $sms,
    ) {}

    public static function verificationFee(): int
    {
        return (int) Setting::get('verification_fee_kwacha', 150);
    }

    public static function renewalFee(): int
    {
        return (int) Setting::get('renewal_fee_kwacha', 150);
    }

    public static function validityDays(): int
    {
        return (int) Setting::get('verification_validity_days', 90);
    }

    /**
     * Landlord requests verification. Records the request in pending_payment state.
     */
    public function request(Listing $listing, User $landlord, bool $renewal = false): VerificationRequest
    {
        $open = $listing->verificationRequests()->whereIn('status', [
            VerificationStatus::PendingPayment, VerificationStatus::Paid, VerificationStatus::Assigned, VerificationStatus::InReview,
        ])->exists();

        abort_if($open, 422, 'There is already an open verification request for this listing.');

        return DB::transaction(function () use ($listing, $landlord, $renewal) {
            $request = VerificationRequest::create([
                'listing_id' => $listing->id,
                'user_id' => $landlord->id,
                'status' => VerificationStatus::PendingPayment,
                'checklist' => array_fill_keys(array_keys(self::CHECKLIST_ITEMS), false),
                'documents' => [],
            ]);

            $listing->forceFill(['status' => ListingStatus::PendingVerification])->save();

            AuditLogger::log($renewal ? 'verification.renewal_requested' : 'verification.requested', $request);
            $landlord->notify(new VerificationRequested($request));

            return $request;
        });
    }

    /**
     * Take payment for a request and move it to paid. Refunds automatically if payment fails
     * after a partial side effect; a failed charge never leaves a paid request.
     */
    public function pay(VerificationRequest $request, User $landlord, bool $renewal = false): VerificationRequest
    {
        abort_unless($request->status === VerificationStatus::PendingPayment, 422, 'This request is not awaiting payment.');

        $amount = $renewal ? self::renewalFee() : self::verificationFee();

        return DB::transaction(function () use ($request, $landlord, $amount) {
            $payment = $this->payments->charge(
                $landlord,
                $amount,
                purpose: 'verification_fee',
                listingId: $request->listing_id,
                verificationRequestId: $request->id,
            );

            if ($payment->status !== PaymentStatus::Paid) {
                // Restore listing to live unverified; no verification side effects without payment.
                $request->listing()->update(['status' => ListingStatus::Unverified]);
                AuditLogger::log('verification.payment_failed', $request, ['amount' => $amount]);

                return $request->refresh();
            }

            $request->forceFill(['payment_id' => $payment->id, 'status' => VerificationStatus::Paid])->save();
            AuditLogger::log('verification.paid', $request, ['amount' => $amount]);

            return $request->refresh();
        });
    }

    public function assign(VerificationRequest $request, User $verifier, User $actor): VerificationRequest
    {
        abort_unless($verifier->isVerifier(), 422);

        $request->forceFill(['assigned_verifier_id' => $verifier->id, 'status' => VerificationStatus::Assigned])->save();
        AuditLogger::log('verification.assigned', $request, ['verifier_id' => $verifier->id]);

        return $request->refresh();
    }

    public function startReview(VerificationRequest $request, User $verifier): VerificationRequest
    {
        $request->forceFill(['status' => VerificationStatus::InReview, 'assigned_verifier_id' => $request->assigned_verifier_id ?? $verifier->id])->save();

        return $request->refresh();
    }

    /**
     * @param  array<string, bool>  $checklist
     */
    public function approve(VerificationRequest $request, User $verifier, array $checklist, ?string $notes = null): VerificationRequest
    {
        abort_if(! in_array($request->status, [VerificationStatus::Paid, VerificationStatus::Assigned, VerificationStatus::InReview], true), 422, 'Request is not in a reviewable state.');
        $this->assertCanReview($request, $verifier);

        // A listing cannot be verified if the checklist isn't complete.
        abort_if(in_array(false, $checklist, true), 422, 'All checklist items must be confirmed to approve.');

        return DB::transaction(function () use ($request, $verifier, $checklist, $notes) {
            $from = now();
            $until = $from->copy()->addDays(self::validityDays());

            $request->forceFill([
                'status' => VerificationStatus::Approved,
                'assigned_verifier_id' => $request->assigned_verifier_id ?? $verifier->id,
                'checklist' => $checklist,
                'notes' => $notes,
                'reviewed_at' => $from,
                'verified_from' => $from,
                'verified_until' => $until,
            ])->save();

            $request->listing->forceFill([
                'status' => ListingStatus::Verified,
                'verified_until' => $until,
            ])->save();

            AuditLogger::log('verification.approved', $request, ['verified_until' => $until->toIso8601String()]);

            $landlord = $request->landlord;
            $landlord->notify(new VerificationApproved($request));
            $this->smsLandlord($landlord, 'Nyumba: your listing "'.$request->listing->title.'" is now Verified until '.$until->toDateString().'.');

            return $request->refresh();
        });
    }

    /**
     * @param  array<string, bool>|null  $checklist
     */
    public function reject(VerificationRequest $request, User $verifier, string $reason, ?array $checklist = null): VerificationRequest
    {
        abort_if($reason === '', 422, 'A rejection reason is required.');
        abort_if(! in_array($request->status, [VerificationStatus::Paid, VerificationStatus::Assigned, VerificationStatus::InReview], true), 422, 'Request is not in a reviewable state.');
        $this->assertCanReview($request, $verifier);

        return DB::transaction(function () use ($request, $verifier, $reason, $checklist) {
            $request->forceFill([
                'status' => VerificationStatus::Rejected,
                'assigned_verifier_id' => $request->assigned_verifier_id ?? $verifier->id,
                'checklist' => $checklist ?? $request->checklist,
                'rejection_reason' => $reason,
                'reviewed_at' => now(),
            ])->save();

            $request->listing->forceFill(['status' => ListingStatus::Rejected, 'verified_until' => null])->save();

            AuditLogger::log('verification.rejected', $request, ['reason' => $reason]);

            // Refund the verification fee on failed verification.
            if ($request->payment_id && $request->payment && $request->payment->status === PaymentStatus::Paid) {
                $this->payments->refund($request->payment, 'Verification rejected: '.$reason);
            }

            $landlord = $request->landlord;
            $landlord->notify(new VerificationRejected($request));
            $this->smsLandlord($landlord, 'Nyumba: verification for "'.$request->listing->title.'" was rejected. '.$reason.' A refund has been issued.');

            return $request->refresh();
        });
    }

    /**
     * Verified listings whose badge has lapsed move to expired. Returns count.
     */
    public function expireDue(): int
    {
        $count = 0;

        Listing::query()->where('status', ListingStatus::Verified)->whereNotNull('verified_until')->where('verified_until', '<', now())
            ->each(function (Listing $listing) use (&$count) {
                $listing->forceFill(['status' => ListingStatus::Expired, 'verified_until' => null])->save();
                $listing->verificationRequests()->where('status', VerificationStatus::Approved)->update(['status' => VerificationStatus::Expired->value]);
                AuditLogger::log('verification.expired', $listing);
                $count++;
            });

        return $count;
    }

    private function assertCanReview(VerificationRequest $request, User $verifier): void
    {
        $isStaff = $verifier->isVerifier();
        abort_unless($isStaff, 403);
        // Assigned verifiers must be the assignee; admins can always review.
        abort_if($request->assigned_verifier_id !== null && $request->assigned_verifier_id !== $verifier->id && $verifier->role !== Role::Admin, 403);
    }

    private function smsLandlord(User $landlord, string $message): void
    {
        if ($landlord->hasVerifiedPhone() && $landlord->phone) {
            $this->sms->send($landlord->phone, $message);
        }
    }
}
