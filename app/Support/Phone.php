<?php

namespace App\Support;

final class Phone
{
    /** "+880 1711-000000" / "০১৭১১০০০০০০" => "01711000000" */
    public static function normalize(?string $phone): ?string
    {
        if ($phone === null || trim($phone) === '') {
            return null;
        }

        $digits = preg_replace('/\D/', '', Bn::toEnglishDigits($phone));

        if (str_starts_with($digits, '880')) {
            $digits = substr($digits, 2);
        }

        return $digits;
    }

    public static function looksLikePhone(string $value): bool
    {
        return (bool) preg_match('/^01\d{9}$/', (string) self::normalize($value));
    }
}
