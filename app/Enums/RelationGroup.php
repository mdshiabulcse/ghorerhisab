<?php

namespace App\Enums;

enum RelationGroup: string
{
    case Family = 'family';
    case Friend = 'friend';
    case Organization = 'organization';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Family => 'পরিবার',
            self::Friend => 'বন্ধু',
            self::Organization => 'প্রতিষ্ঠান',
            self::Other => 'অন্যান্য',
        };
    }
}
