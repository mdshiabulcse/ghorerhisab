<?php

namespace App\Enums;

enum Direction: string
{
    case In = 'in';
    case Out = 'out';

    public function label(): string
    {
        return match ($this) {
            self::In => 'Cash In',
            self::Out => 'Cash Out',
        };
    }

    public function sign(): int
    {
        return $this === self::In ? 1 : -1;
    }
}
