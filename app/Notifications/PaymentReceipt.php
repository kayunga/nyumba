<?php

namespace App\Notifications;

use App\Models\Payment;
use Illuminate\Notifications\Messages\MailMessage;

class PaymentReceipt extends MarketplaceNotification
{
    public function __construct(public Payment $payment) {}

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Receipt '.$this->payment->receipt_number)
            ->line('Payment received: K'.number_format($this->payment->amount).' ('.$this->payment->currency.').')
            ->line('Receipt: '.$this->payment->receipt_number.'. Reference: '.$this->payment->provider_reference.'.')
            ->line('No commission on your tenancy, ever.');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return ['payment_id' => $this->payment->id, 'message' => 'Payment received.', 'receipt_number' => $this->payment->receipt_number];
    }
}
