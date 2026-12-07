<?php

namespace App\Enums;

enum ConversationRole: string
{
    case Owner = 'owner';
    case Member = 'member';

    public function label(): string
    {
        return match ($this) {
            self::Owner => 'মালিক',
            self::Member => 'সদস্য',
        };
    }
}
