<?php

namespace App\Services\Sms;

use Illuminate\Support\Facades\Http;

class AfricasTalkingSmsSender implements SmsSender
{
    public function __construct(
        private readonly string $username,
        private readonly string $apiKey,
        private readonly ?string $senderId = null,
        private readonly bool $sandbox = false,
    ) {}

    public function send(string $phone, string $message): void
    {
        $host = $this->sandbox ? 'api.sandbox.africastalking.com' : 'api.africastalking.com';

        Http::withHeaders(['apiKey' => $this->apiKey, 'Accept' => 'application/json'])
            ->asForm()
            ->timeout(10)
            ->retry(2, 200)
            ->post("https://{$host}/version1/messaging", array_filter([
                'username' => $this->username,
                'to' => $phone,
                'message' => $message,
                'from' => $this->senderId,
            ]))
            ->throw();
    }
}
