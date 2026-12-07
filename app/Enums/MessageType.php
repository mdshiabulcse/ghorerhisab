<?php

namespace App\Enums;

enum MessageType: string
{
    case Text = 'text';
    case Image = 'image';
    case Transfer = 'transfer';
    case System = 'system';

    public function label(): string
    {
        return match ($this) {
            self::Text => 'টেক্সট',
            self::Image => 'ছবি',
            self::Transfer => 'ট্রান্সফার',
            self::System => 'সিস্টেম',
        };
    }
}
