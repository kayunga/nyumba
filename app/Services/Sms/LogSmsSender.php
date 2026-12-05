<?php

namespace App\Services\Sms;

use App\Support\ZambianPhone;
use Illuminate\Support\Facades\Log;

/**
 * Development driver: writes the message to the log instead of sending it.
 * Never use in production, as OTP codes would be logged.
 */
class LogSmsSender implements SmsSender
{
    public function send(string $phone, string $message): void
    {
        // Never log message bodies: OTP codes and personal data must not end up in logs.
        Log::info('SMS (log driver) to '.ZambianPhone::mask($phone).' [body redacted]');
    }
}
