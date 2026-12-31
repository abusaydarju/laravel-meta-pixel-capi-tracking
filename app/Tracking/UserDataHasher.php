<?php

namespace App\Tracking;

/**
 * Normalises and SHA-256 hashes customer data for Meta advanced matching.
 * Raw email/phone must never be sent to the Conversions API.
 */
class UserDataHasher
{
    public static function email(?string $email): ?string
    {
        if (! $email) {
            return null;
        }

        $normalised = strtolower(trim($email));

        return $normalised === '' ? null : hash('sha256', $normalised);
    }

    /**
     * Digits only, with country code. Bangladeshi local numbers
     * (01XXXXXXXXX) are converted to international format (8801XXXXXXXXX)
     * so the hash matches what Meta expects.
     */
    public static function phone(?string $phone, string $defaultCountryCode = '880'): ?string
    {
        if (! $phone) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $phone);

        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = $defaultCountryCode.substr($digits, 1);
        }

        return hash('sha256', $digits);
    }

    public static function normalisePhone(?string $phone, string $defaultCountryCode = '880'): ?string
    {
        if (! $phone) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $phone);

        if ($digits === '') {
            return null;
        }

        return str_starts_with($digits, '0')
            ? $defaultCountryCode.substr($digits, 1)
            : $digits;
    }
}
