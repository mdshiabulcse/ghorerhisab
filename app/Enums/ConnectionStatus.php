<?php

namespace App\Enums;

enum ConnectionStatus: string
{
    case Pending = 'pending';
    case Accepted = 'accepted';
    case Declined = 'declined';
    case Blocked = 'blocked';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'অপেক্ষমাণ',
            self::Accepted => 'গ্রহণ করা',
            self::Declined => 'বাতিল',
            self::Blocked => 'ব্লক',
        };
    }
}
