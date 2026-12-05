<?php

return [

    'document_disk' => env('VERIFICATION_DOCUMENT_DISK', 'private'),

    'renewal_reminder_days' => (int) env('VERIFICATION_RENEWAL_REMINDER_DAYS', 14),

];
