<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Bangla formatting for server-rendered text (notifications, e-mails, PDF).
 * Mirrors resources/js/lib/format.js.
 */
final class Bn
{
    private const DIGITS = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];

    public const MONTHS = [
        1 => 'জানুয়ারি', 'ফেব্রুয়ারি', 'মার্চ', 'এপ্রিল', 'মে', 'জুন',
        'জুলাই', 'আগস্ট', 'সেপ্টেম্বর', 'অক্টোবর', 'নভেম্বর', 'ডিসেম্বর',
    ];

    public static function digits(string|int|float|null $value): string
    {
        return str_replace(range(0, 9), self::DIGITS, (string) $value);
    }

    public static function toEnglishDigits(string $value): string
    {
        return str_replace(self::DIGITS, range(0, 9), $value);
    }

    /** 4520000 => "45,20,000" (Bangladeshi grouping), in Bangla digits. */
    public static function number(string|int|float|null $amount): string
    {
        $value = Money::abs(Money::normalize((string) ($amount ?? '0')));
        [$int, $frac] = explode('.', $value);

        if (strlen($int) > 3) {
            $last3 = substr($int, -3);
            $rest = substr($int, 0, -3);
            $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);
            $int = $rest.','.$last3;
        }

        return self::digits($frac === '00' ? $int : $int.'.'.$frac);
    }

    /** "৳ ৪৫,২০০"; negative values get "− " in front. */
    public static function money(string|int|float|null $amount): string
    {
        $negative = Money::isNegative(Money::normalize((string) ($amount ?? '0')));

        return ($negative ? '− ' : '').'৳ '.self::number($amount);
    }

    public static function signedMoney(string|int|float $amount, string $direction): string
    {
        return ($direction === 'in' ? '+ ' : '− ').'৳ '.self::number($amount);
    }

    public static function date(CarbonInterface $date, bool $withYear = true): string
    {
        $date = self::local($date);
        $text = self::digits($date->day).' '.self::MONTHS[$date->month];

        return $withYear ? $text.' '.self::digits($date->year) : $text;
    }

    public static function dayPeriod(int $hour): string
    {
        return match (true) {
            $hour < 4 => 'রাত',
            $hour < 6 => 'ভোর',
            $hour < 12 => 'সকাল',
            $hour < 15 => 'দুপুর',
            $hour < 18 => 'বিকাল',
            $hour < 20 => 'সন্ধ্যা',
            default => 'রাত',
        };
    }

    public static function time(CarbonInterface $date): string
    {
        $date = self::local($date);
        $hour12 = $date->hour % 12 ?: 12;

        return self::dayPeriod($date->hour).' '.self::digits($hour12.':'.$date->format('i'));
    }

    public static function dateTime(CarbonInterface $date): string
    {
        return self::date($date).', '.self::time($date);
    }

    public const SHORT_MONTHS = [
        1 => 'জানু', 'ফেব্রু', 'মার্চ', 'এপ্রিল', 'মে', 'জুন',
        'জুলাই', 'আগস্ট', 'সেপ্টে', 'অক্টো', 'নভে', 'ডিসে',
    ];

    /** "১০ ডিসে" */
    public static function shortDate(CarbonInterface $date): string
    {
        $date = self::local($date);

        return self::digits($date->day).' '.self::SHORT_MONTHS[$date->month];
    }

    /** "০১/১২" */
    public static function dayMonth(CarbonInterface $date): string
    {
        return self::digits(self::local($date)->format('d/m'));
    }

    /** "০১ – ০৭ ডিসেম্বর ২০২৬" */
    public static function range(CarbonInterface $from, CarbonInterface $to): string
    {
        $from = self::local($from);
        $to = self::local($to);

        if ($from->isSameDay($to)) {
            return self::date($from);
        }

        if ($from->isSameMonth($to)) {
            return self::digits($from->format('d')).' – '.self::digits($to->format('d')).' '.self::MONTHS[$to->month].' '.self::digits($to->year);
        }

        return self::date($from, ! $from->isSameYear($to)).' – '.self::date($to);
    }

    private static function local(CarbonInterface $date): CarbonInterface
    {
        return Carbon::instance($date)->setTimezone(config('app.timezone'));
    }
}
