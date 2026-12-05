<?php

namespace App\Support;

class ZambianPhone
{
    /**
     * Normalise a Zambian mobile number to E.164 (+260XXXXXXXXX), or null if invalid.
     */
    public static function normalize(string $input): ?string
    {
        $digits = preg_replace('/[\s\-().]/', '', $input) ?? '';

        if (str_starts_with($digits, '+260')) {
            $digits = substr($digits, 4);
        } elseif (str_starts_with($digits, '00260')) {
            $digits = substr($digits, 5);
        } elseif (str_starts_with($digits, '260')) {
            $digits = substr($digits, 3);
        } elseif (str_starts_with($digits, '0')) {
            $digits = substr($digits, 1);
        }

        return preg_match('/^[79]\d{8}$/', $digits) === 1 ? '+260'.$digits : null;
    }

    public static function mask(string $phone): string
    {
        return substr($phone, 0, 6).'****'.substr($phone, -2);
    }
}
