<?php

namespace App\Enums;

enum SharedTransferStatus: string
{
    case Pending = 'pending';
    case Accepted = 'accepted';
    case Ignored = 'ignored';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'অপেক্ষমাণ',
            self::Accepted => 'যোগ হয়েছে',
            self::Ignored => 'এড়িয়ে গেছেন',
        };
    }
}
