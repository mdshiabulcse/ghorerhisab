<?php

namespace App\Services;

use App\Enums\AccountType;
use App\Enums\Direction;
use App\Enums\RelationGroup;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\Book;
use App\Models\Category;
use App\Models\Contact;
use App\Models\Purpose;
use App\Models\Scopes\UserScope;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Chips and select options for the Cash In / Cash Out / Transfer screen.
 * Each chip tells the page which transaction type it creates and what the left select asks for:
 * contact, expense_category, to_account or card.
 */
class EntryOptionsService
{
    private const FAVOURITE_CONTACTS = 4;

    public function forUser(User $user, Book $book): array
    {
        $categories = Category::ownedBy($user)->orderBy('sort_order')->orderBy('id')->get();
        $contacts = Contact::ownedBy($user)->with('relationType')->orderBy('name')->get();
        $accounts = Account::ownedBy($user)->where('book_id', $book->id)->active()->ordered()->get();

        $byType = fn (TransactionType $type) => $categories->first(fn (Category $c) => $c->txn_type === $type);

        $inChips = $categories
            ->where('direction', Direction::In)
            ->map(fn (Category $c) => $this->chip("cat-{$c->id}", $c->name, $c->txn_type ?? TransactionType::Income, $c->id, null, 'contact'))
            ->values();

        $outChips = collect([$this->chip('expense', 'খরচ', TransactionType::Expense, null, null, 'expense_category')]);

        $familyCategory = $byType(TransactionType::Transfer);
        foreach ($this->favouriteContacts($user, $contacts) as $contact) {
            $outChips->push($this->chip("contact-{$contact->id}", $contact->short_name.'কে', TransactionType::Transfer, $familyCategory?->id, $contact->id, 'contact'));
        }

        foreach ([TransactionType::LoanGiven, TransactionType::LoanRepay, TransactionType::Dps] as $type) {
            $category = $byType($type);
            $outChips->push($this->chip("type-{$type->value}", $category?->name ?? $type->label(), $type, $category?->id, null, 'contact'));
        }

        $transferChips = [
            $this->chip('own-wallet', 'নিজের ওয়ালেটে', TransactionType::Transfer, null, null, 'to_account'),
            $this->chip('to-person', 'অন্য ব্যক্তিকে', TransactionType::Transfer, $familyCategory?->id, null, 'contact'),
            $this->chip('card-bill', 'কার্ডের বিল', TransactionType::CardPayment, null, null, 'card'),
        ];

        return [
            'chips' => ['in' => $inChips->all(), 'out' => $outChips->all(), 'transfer' => $transferChips],
            'expenseCategories' => $categories
                ->filter(fn (Category $c) => $c->direction === Direction::Out && $c->txn_type === TransactionType::Expense)
                ->map(fn (Category $c) => ['value' => $c->id, 'label' => $c->name])->values()->all(),
            'contacts' => $contacts->map(fn (Contact $c) => [
                'value' => $c->id,
                'label' => $c->name,
                'family' => $c->relationType?->group === RelationGroup::Family,
            ])->values()->all(),
            'purposes' => Purpose::ownedBy($user)->orderBy('sort_order')->orderBy('id')->get()
                ->map(fn (Purpose $p) => ['value' => $p->id, 'label' => $p->name])->all(),
            'wallets' => $accounts->reject(fn (Account $a) => $a->isCreditCard())
                ->map(fn (Account $a) => ['value' => $a->id, 'label' => $a->name, 'balance' => (string) $a->balance])->values()->all(),
            'cards' => $accounts->filter(fn (Account $a) => $a->type === AccountType::CreditCard)
                ->map(fn (Account $a) => ['value' => $a->id, 'label' => $a->name, 'balance' => (string) $a->balance])->values()->all(),
        ];
    }

    /** People the user sends money to most often. */
    private function favouriteContacts(User $user, $contacts)
    {
        $usage = Transaction::withoutGlobalScope(UserScope::class)
            ->where('user_id', $user->id)
            ->whereNotNull('contact_id')
            ->groupBy('contact_id')
            ->select('contact_id', DB::raw('COUNT(*) AS uses'))
            ->pluck('uses', 'contact_id');

        return $contacts
            ->sortBy([fn ($a, $b) => ($usage[$b->id] ?? 0) <=> ($usage[$a->id] ?? 0), fn ($a, $b) => $a->id <=> $b->id])
            ->take(self::FAVOURITE_CONTACTS);
    }

    private function chip(string $key, string $label, TransactionType $type, ?int $categoryId, ?int $contactId, string $field): array
    {
        return [
            'key' => $key,
            'label' => $label,
            'type' => $type->value,
            'category_id' => $categoryId,
            'contact_id' => $contactId,
            'field' => $field,
            'requires_contact' => $type->requiresContact() || $key === 'to-person',
        ];
    }
}
