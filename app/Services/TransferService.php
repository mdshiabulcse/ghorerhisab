<?php

namespace App\Services;

use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class TransferService
{
    public function __construct(private readonly TransactionService $transactions)
    {
    }

    /** Between two of the user's own wallets. Paying into a credit card is recorded as a card payment. */
    public function toAccount(User $user, array $data): Transaction
    {
        if (empty($data['to_account_id'])) {
            throw ValidationException::withMessages(['to_account_id' => 'কোন ওয়ালেটে যাবে, বাছাই করুন।']);
        }

        $destination = Account::ownedBy($user)->find($data['to_account_id']);
        $type = $destination?->isCreditCard() ? TransactionType::CardPayment : TransactionType::Transfer;

        return $this->transactions->record($user, $type, [...$data, 'contact_id' => null]);
    }

    /** Money given to a person, with a purpose (ওষুধ, মাসিক খরচ …). */
    public function toContact(User $user, array $data): Transaction
    {
        if (empty($data['contact_id'])) {
            throw ValidationException::withMessages(['contact_id' => 'কাকে পাঠাবেন, বাছাই করুন।']);
        }

        return $this->transactions->record($user, TransactionType::Transfer, [...$data, 'to_account_id' => null]);
    }
}
