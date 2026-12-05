<?php

return [

    /*
    | "africastalking" or "log". The log driver never calls an external service.
    */
    'driver' => env('SMS_DRIVER', 'log'),

    'africastalking' => [
        'username' => env('AT_USERNAME'),
        'api_key' => env('AT_API_KEY'),
        'sender_id' => env('AT_SENDER_ID'),
        'sandbox' => (bool) env('AT_SANDBOX', false),
    ],

    'otp' => [
        'ttl_minutes' => 10,
        'max_attempts' => 5,
    ],

];
