<?php

namespace App\Notifications;

use App\Models\Payment;
use Illuminate\Notifications\Messages\MailMessage;

class PaymentRefunded extends MarketplaceNotification
{
    public function __construct(public Payment $payment) {}

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Refund issued '.$this->payment->receipt_number)
            ->line('K'.number_format($this->payment->amount).' has been refunded.')
            ->line('Reference: '.$this->payment->provider_reference.'.');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return ['payment_id' => $this->payment->id, 'message' => 'Payment refunded.'];
    }
}
