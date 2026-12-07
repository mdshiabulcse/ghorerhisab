<?php

namespace App\Enums;

enum NotificationEvent: string
{
    case Transfer = 'transfer';
    case Due = 'due';
    case Login = 'login';
    case LargeTransaction = 'large_transaction';

    public function label(): string
    {
        return match ($this) {
            self::Transfer => 'ব্যালেন্স ট্রান্সফার',
            self::Due => 'কিস্তি ও কার্ডের বিল',
            self::Login => 'নতুন ডিভাইসে লগইন',
            self::LargeTransaction => 'বড় লেনদেন',
        };
    }

    /** Login alerts can never be switched off. */
    public function isLocked(): bool
    {
        return $this === self::Login;
    }

    /** @return array{in_app: bool, email: bool, threshold_amount: ?string} */
    public function defaults(): array
    {
        return [
            'in_app' => true,
            'email' => true,
            'threshold_amount' => $this === self::LargeTransaction ? '10000.00' : null,
        ];
    }
}
