<?php

namespace App\Notifications;

use App\Models\VerificationRequest;
use App\Services\Verification\VerificationWorkflow;
use Illuminate\Notifications\Messages\MailMessage;

class VerificationRequested extends MarketplaceNotification
{
    public function __construct(public VerificationRequest $request) {}

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Verification requested')
            ->line('We received your verification request for "'.$this->request->listing->title.'".')
            ->line('Your verification fee of K'.VerificationWorkflow::verificationFee().' applies.')
            ->action('Track verification', route('landlord.listings.edit', $this->request->listing_id));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return ['verification_request_id' => $this->request->id, 'listing_id' => $this->request->listing_id, 'message' => 'Verification requested.'];
    }
}
