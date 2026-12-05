<?php

namespace App\Notifications;

use App\Models\Listing;
use Illuminate\Notifications\Messages\MailMessage;

class VerificationExpired extends MarketplaceNotification
{
    public function __construct(public Listing $listing) {}

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your Verified badge has expired')
            ->line('"'.$this->listing->title.'" is no longer shown as Verified. Renew verification to get the badge back.')
            ->action('Renew verification', route('landlord.listings.edit', $this->listing));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return ['listing_id' => $this->listing->id, 'message' => 'Verification expired.'];
    }
}
