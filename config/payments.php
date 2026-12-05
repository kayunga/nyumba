<?php

return [

    /*
    | "fake" sandbox now; a real MTN MoMo / Airtel Money aggregator binding comes later.
    */
    'provider' => env('PAYMENTS_PROVIDER', 'fake'),

    'fake_fail' => (bool) env('PAYMENTS_FAKE_FAIL', false),

    'webhook_secret' => env('PAYMENTS_WEBHOOK_SECRET', ''),

];
