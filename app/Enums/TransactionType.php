<?php

namespace App\Enums;

enum TransactionType: string
{
    case Income = 'income';
    case Expense = 'expense';
    case Transfer = 'transfer';
    case LoanGiven = 'loan_given';
    case LoanTaken = 'loan_taken';
    case LoanRepay = 'loan_repay';
    case LoanReceive = 'loan_receive';
    case Emi = 'emi';
    case Dps = 'dps';
    case CardPayment = 'card_payment';

    public function direction(): Direction
    {
        return match ($this) {
            self::Income, self::LoanTaken, self::LoanReceive => Direction::In,
            default => Direction::Out,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Income => 'আয়',
            self::Expense => 'খরচ',
            self::Transfer => 'ট্রান্সফার',
            self::LoanGiven => 'ধার দিলাম',
            self::LoanTaken => 'ধার নিলাম',
            self::LoanRepay => 'ধার শোধ',
            self::LoanReceive => 'ধার ফেরত পেলাম',
            self::Emi => 'EMI কিস্তি',
            self::Dps => 'DPS কিস্তি',
            self::CardPayment => 'কার্ডের বিল',
        };
    }

    public function requiresContact(): bool
    {
        return in_array($this, [self::LoanGiven, self::LoanTaken, self::LoanRepay, self::LoanReceive], true);
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
