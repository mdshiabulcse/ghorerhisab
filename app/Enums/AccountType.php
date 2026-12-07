<?php

namespace App\Enums;

enum AccountType: string
{
    case Cash = 'cash';
    case Bank = 'bank';
    case Mfs = 'mfs';
    case CreditCard = 'credit_card';

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'ক্যাশ',
            self::Bank => 'ব্যাংক',
            self::Mfs => 'মোবাইল ব্যাংকিং',
            self::CreditCard => 'ক্রেডিট কার্ড',
        };
    }

    public function isCredit(): bool
    {
        return $this === self::CreditCard;
    }

    /** @return list<array{value: string, label: string}> */
    public static function options(): array
    {
        return array_map(fn (self $t) => ['value' => $t->value, 'label' => $t->label()], self::cases());
    }
}
