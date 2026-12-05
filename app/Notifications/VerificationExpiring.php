<?php

namespace App\Notifications;

use App\Models\Listing;
use Illuminate\Notifications\Messages\MailMessage;

class VerificationExpiring extends MarketplaceNotification
{
    public function __construct(public Listing $listing, public int $daysLeft) {}

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your Verified badge expires in '.$this->daysLeft.' days')
            ->line('"'.$this->listing->title.'" will no longer show as Verified on '.$this->listing->verified_until?->toDateString().'.')
            ->action('Renew verification', route('landlord.listings.edit', $this->listing));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return ['listing_id' => $this->listing->id, 'message' => 'Verification expiring.', 'days_left' => $this->daysLeft];
    }
}
