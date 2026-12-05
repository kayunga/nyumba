<?php

return [

    /*
    | Disk that holds public listing photos (S3-compatible public bucket in production).
    */
    'photo_disk' => env('LISTING_PHOTO_DISK', 'public'),

    'cities' => ['Lusaka', 'Ndola'],

    'max_photos' => 12,

    /*
    | Fraud control: how many unverified listings one landlord can have live at once.
    */
    'max_live_unverified' => (int) env('LISTINGS_MAX_LIVE_UNVERIFIED', 3),

    'photo_max_kilobytes' => (int) env('LISTING_PHOTO_MAX_KILOBYTES', 51200),

    'gender_preferences' => ['any', 'male', 'female'],

];
