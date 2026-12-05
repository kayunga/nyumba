<?php

namespace App\Notifications;

use App\Models\VerificationRequest;
use Illuminate\Notifications\Messages\MailMessage;

class VerificationRejected extends MarketplaceNotification
{
    public function __construct(public VerificationRequest $request) {}

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Verification not approved')
            ->line('We could not verify "'.$this->request->listing->title.'".')
            ->line('Reason: '.$this->request->rejection_reason)
            ->line('Your verification fee has been refunded.')
            ->action('Update your listing', route('landlord.listings.edit', $this->request->listing_id));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return ['verification_request_id' => $this->request->id, 'listing_id' => $this->request->listing_id, 'message' => 'Verification rejected.', 'reason' => $this->request->rejection_reason];
    }
}
