<?php

namespace App\Enums;

enum LoanKind: string
{
    case Taken = 'taken';
    case Given = 'given';
    case Dps = 'dps';

    public function label(): string
    {
        return match ($this) {
            self::Taken => 'নেওয়া লোন',
            self::Given => 'দেওয়া লোন',
            self::Dps => 'DPS / সঞ্চয়',
        };
    }

    /** @return list<array{value: string, label: string}> */
    public static function options(): array
    {
        return array_map(fn (self $k) => ['value' => $k->value, 'label' => $k->label()], self::cases());
    }
}
