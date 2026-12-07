<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Money helpers on decimal strings (scale 2) using bcmath, so amounts never pass through float.
 */
final class Money
{
    public const SCALE = 2;

    public static function normalize(string|int|null $value): string
    {
        $value = trim((string) ($value ?? '0'));
        $value = Bn::toEnglishDigits($value);
        $value = str_replace([',', ' ', '৳'], '', $value);

        if ($value === '' || $value === '-') {
            return '0.00';
        }

        if (! preg_match('/^-?\d+(\.\d+)?$/', $value)) {
            throw new InvalidArgumentException("Invalid money value [{$value}].");
        }

        return bcadd($value, '0', self::SCALE);
    }

    public static function add(string $a, string $b): string
    {
        return bcadd(self::normalize($a), self::normalize($b), self::SCALE);
    }

    public static function sub(string $a, string $b): string
    {
        return bcsub(self::normalize($a), self::normalize($b), self::SCALE);
    }

    public static function mul(string $a, string|int $b): string
    {
        return bcmul(self::normalize($a), (string) $b, self::SCALE);
    }

    public static function cmp(string $a, string $b): int
    {
        return bccomp(self::normalize($a), self::normalize($b), self::SCALE);
    }

    public static function isNegative(string $a): bool
    {
        return self::cmp($a, '0') < 0;
    }

    public static function abs(string $a): string
    {
        return self::isNegative($a) ? self::mul($a, -1) : self::normalize($a);
    }

    public static function sum(iterable $values): string
    {
        $total = '0.00';
        foreach ($values as $value) {
            $total = self::add($total, (string) $value);
        }

        return $total;
    }

    /** Percentage share as an integer 0–100. */
    public static function percent(string $part, string $whole): int
    {
        if (self::cmp($whole, '0') === 0) {
            return 0;
        }

        return (int) round((float) bcdiv(bcmul(self::normalize($part), '100', 4), self::normalize($whole), 4));
    }
}
