<?php

namespace App\Services;

use App\Enums\AccountType;
use App\Models\Account;
use App\Models\Book;
use App\Models\User;
use App\Support\Money;
use Illuminate\Validation\ValidationException;

class WalletService
{
    /** The opening balance is set once; after that only transactions change the balance. */
    public function create(User $user, Book $book, array $data): Account
    {
        $type = AccountType::from($data['type']);
        $opening = Money::normalize($data['opening_balance'] ?? '0');

        if (! $type->isCredit() && Money::isNegative($opening)) {
            throw ValidationException::withMessages(['opening_balance' => 'শুরুর ব্যালেন্স শূন্যের কম হতে পারে না।']);
        }

        // For a card the form asks how much is owed; the balance of a card in debt is negative.
        if ($type->isCredit()) {
            $opening = Money::mul(Money::abs($opening), -1);
            $limit = Money::normalize($data['credit_limit'] ?? '0');

            if (Money::cmp(Money::abs($opening), $limit) > 0) {
                throw ValidationException::withMessages(['opening_balance' => 'বকেয়া কার্ডের লিমিটের বেশি হতে পারে না।']);
            }
        }

        return Account::create([
            'user_id' => $user->id,
            'book_id' => $book->id,
            'name' => $data['name'],
            'type' => $type,
            'opening_balance' => $opening,
            'balance' => $opening,
            'credit_limit' => $type->isCredit() ? Money::normalize($data['credit_limit'] ?? '0') : null,
            ...$this->cardDetails($type, $data),
            'is_active' => true,
            'sort_order' => (int) Account::ownedBy($user)->where('book_id', $book->id)->max('sort_order') + 1,
        ]);
    }

    public function update(Account $account, array $data): Account
    {
        $type = AccountType::from($data['type'] ?? $account->type->value);

        if ($type !== $account->type && $account->hasTransactions()) {
            throw ValidationException::withMessages(['type' => 'লেনদেন আছে এমন ওয়ালেটের ধরন বদলানো যায় না।']);
        }

        $account->update([
            'name' => $data['name'],
            'type' => $type,
            'credit_limit' => $type->isCredit() ? Money::normalize($data['credit_limit'] ?? '0') : null,
            ...$this->cardDetails($type, $data),
            'is_active' => (bool) ($data['is_active'] ?? true),
        ]);

        return $account;
    }

    private function cardDetails(AccountType $type, array $data): array
    {
        if (! $type->isCredit()) {
            return ['card_issuer' => null, 'card_last4' => null, 'statement_day' => null, 'due_day' => null];
        }

        return [
            'card_issuer' => filled($data['card_issuer'] ?? null) ? trim($data['card_issuer']) : null,
            'card_last4' => $data['card_last4'] ?? null,
            'statement_day' => $data['statement_day'] ?? null,
            'due_day' => $data['due_day'] ?? null,
        ];
    }

    /** Wallets with history are switched off instead of deleted, so statements stay correct. */
    public function delete(Account $account): bool
    {
        if ($account->hasTransactions()) {
            $account->update(['is_active' => false]);

            return false;
        }

        $account->delete();

        return true;
    }
}
