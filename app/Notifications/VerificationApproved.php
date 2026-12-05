<?php

namespace App\Notifications;

use App\Models\VerificationRequest;
use Illuminate\Notifications\Messages\MailMessage;

class VerificationApproved extends MarketplaceNotification
{
    public function __construct(public VerificationRequest $request) {}

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your listing is verified')
            ->line('"'.$this->request->listing->title.'" has been approved and is now Verified.')
            ->line('Valid until '.$this->request->verified_until?->toDateString().'. We will remind you before it lapses.')
            ->action('View listing', route('listings.show', $this->request->listing));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return ['verification_request_id' => $this->request->id, 'listing_id' => $this->request->listing_id, 'message' => 'Verification approved.'];
    }
}
