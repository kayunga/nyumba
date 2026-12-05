<?php

namespace App\Http\Controllers\Verification;

use App\Enums\VerificationStatus;
use App\Http\Controllers\Controller;
use App\Models\Listing;
use App\Models\VerificationRequest;
use App\Services\Verification\VerificationDocuments;
use App\Services\Verification\VerificationWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class VerificationController extends Controller
{
    public function __construct(private readonly VerificationWorkflow $workflow) {}

    /** Landlord view of a listing's verification status. */
    public function show(Listing $listing): Response
    {
        Gate::authorize('update', $listing);

        $request = $listing->verificationRequests()->latest()->first();
        $payment = $request?->payment;

        return Inertia::render('landlord/verification', [
            'listing' => ['id' => $listing->id, 'title' => $listing->title, 'slug' => $listing->slug, 'status' => $listing->status->value, 'verified_until' => $listing->verified_until?->toIso8601String()],
            'request' => $request ? $this->requestPayload($request) : null,
            'payment' => $payment ? [
                'receipt_number' => $payment->receipt_number,
                'amount' => $payment->amount,
                'status' => $payment->status->value,
                'provider_reference' => $payment->provider_reference,
            ] : null,
            'fee' => VerificationWorkflow::verificationFee(),
            'renewalFee' => VerificationWorkflow::renewalFee(),
            'validityDays' => VerificationWorkflow::validityDays(),
            'checklistItems' => VerificationWorkflow::CHECKLIST_ITEMS,
        ]);
    }

    public function store(Request $request, Listing $listing): RedirectResponse
    {
        Gate::authorize('update', $listing);
        abort_unless($listing->status->isLive(), 422, 'Publish your listing before requesting verification.');

        $renewal = $request->boolean('renewal', false) || $listing->status->value === 'expired';

        $verification = $this->workflow->request($listing, $request->user(), $renewal);

        return to_route('landlord.verification.show', $listing);
    }

    public function pay(Request $request, Listing $listing): RedirectResponse
    {
        Gate::authorize('update', $listing);

        $verification = $listing->verificationRequests()
            ->where('status', VerificationStatus::PendingPayment)
            ->latest()->firstOrFail();

        $this->workflow->pay($verification, $request->user(), renewal: $request->boolean('renewal'));

        return to_route('landlord.verification.show', $listing);
    }

    /** @return array<string, mixed> */
    private function requestPayload(VerificationRequest $request): array
    {
        $documents = collect($request->documents ?? [])->map(fn (array $doc) => [
            'kind' => $doc['kind'],
            'original_name' => $doc['original_name'],
            'url' => VerificationDocuments::signedUrl($doc['path']),
        ])->all();

        return [
            'id' => $request->id,
            'status' => $request->status->value,
            'status_label' => $request->status->label(),
            'assigned_verifier' => $request->verifier?->name,
            'checklist' => $request->checklist,
            'documents' => $documents,
            'notes' => $request->notes,
            'rejection_reason' => $request->rejection_reason,
            'verified_from' => $request->verified_from?->toIso8601String(),
            'verified_until' => $request->verified_until?->toIso8601String(),
        ];
    }
}
