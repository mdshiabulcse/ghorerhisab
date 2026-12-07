<?php

namespace App\Enums;

enum ConversationType: string
{
    case Direct = 'direct';
    case Group = 'group';

    public function label(): string
    {
        return match ($this) {
            self::Direct => 'সরাসরি চ্যাট',
            self::Group => 'গ্রুপ চ্যাট',
        };
    }
}
