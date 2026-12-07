<?php

namespace App\Services;

use App\Enums\AccountType;
use App\Models\Account;
use App\Models\Book;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

class BookService
{
    public function __construct(private readonly UserSetupService $setup)
    {
    }

    public function current(User $user): Book
    {
        $book = $user->current_book_id ? Book::ownedBy($user)->find($user->current_book_id) : null;

        if ($book) {
            return $book;
        }

        $book = Book::ownedBy($user)->orderBy('id')->first() ?? $this->setup->setUp($user);
        $user->forceFill(['current_book_id' => $book->id])->save();

        return $book;
    }

    /** New book with a ক্যাশ wallet holding the opening balance. */
    public function create(User $user, array $data): Book
    {
        return DB::transaction(function () use ($user, $data) {
            $opening = Money::normalize($data['opening_balance'] ?? '0');

            $book = Book::create(['user_id' => $user->id, 'name' => $data['name'], 'opening_balance' => $opening]);

            Account::create([
                'user_id' => $user->id,
                'book_id' => $book->id,
                'name' => AccountType::Cash->label(),
                'type' => AccountType::Cash,
                'opening_balance' => $opening,
                'balance' => $opening,
            ]);

            $user->forceFill(['current_book_id' => $book->id])->save();

            return $book;
        });
    }

    public function rename(Book $book, string $name): Book
    {
        $book->update(['name' => $name]);

        return $book;
    }

    public function switchTo(User $user, Book $book): void
    {
        $user->forceFill(['current_book_id' => $book->id])->save();
    }
}
