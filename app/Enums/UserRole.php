<?php

namespace App\Enums;

enum UserRole: string
{
    case General = 'general';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::General => 'সাধারণ ইউজার',
            self::Admin => 'অ্যাডমিন',
        };
    }
}
