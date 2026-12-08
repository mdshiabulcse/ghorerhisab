<?php

namespace App\Services;

use App\Enums\Direction;
use App\Enums\TransactionType;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class CategoryService
{
    /**
     * Expense categories for settings + entry: system defaults + this user's own.
     *
     * @return list<array{id: int, name: string, is_system: bool, can_edit: bool}>
     */
    public function expenseList(User $user): array
    {
        return Category::ownedBy($user)
            ->where('direction', Direction::Out)
            ->where('txn_type', TransactionType::Expense)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (Category $c) => [
                'id' => $c->id,
                'name' => $c->name,
                'is_system' => $c->user_id === null,
                'can_edit' => $c->user_id !== null && (int) $c->user_id === (int) $user->id,
            ])
            ->all();
    }

    public function createExpense(User $user, string $name): Category
    {
        $name = $this->clean($name);
        $this->assertUniqueExpense($user, $name);

        $max = (int) Category::ownedBy($user)
            ->where('direction', Direction::Out)
            ->where('txn_type', TransactionType::Expense)
            ->max('sort_order');

        return Category::create([
            'user_id' => $user->id,
            'name' => $name,
            'direction' => Direction::Out,
            'txn_type' => TransactionType::Expense,
            'sort_order' => $max + 1,
        ]);
    }

    public function update(Category $category, string $name): Category
    {
        $this->assertOwned($category);
        $name = $this->clean($name);
        $this->assertUniqueExpense($category->user, $name, $category->id);

        $category->update(['name' => $name]);

        return $category;
    }

    public function delete(Category $category): void
    {
        $this->assertOwned($category);

        if (Transaction::query()->where('category_id', $category->id)->exists()) {
            throw ValidationException::withMessages([
                'category' => 'এই খরচে লেনদেন আছে, তাই মুছে ফেলা যাবে না।',
            ]);
        }

        $category->delete();
    }

    private function assertOwned(Category $category): void
    {
        if ($category->isSystemRow()) {
            throw ValidationException::withMessages(['category' => 'সিস্টেমের খরচ বদলানো যায় না।']);
        }
    }

    private function assertUniqueExpense(User $user, string $name, ?int $ignoreId = null): void
    {
        $exists = Category::ownedBy($user)
            ->where('direction', Direction::Out)
            ->where('txn_type', TransactionType::Expense)
            ->where('name', $name)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages(['name' => 'এই নামে খরচ ইতিমধ্যে আছে।']);
        }
    }

    private function clean(string $name): string
    {
        $name = trim($name);

        if ($name === '') {
            throw ValidationException::withMessages(['name' => 'খরচের নাম লিখুন।']);
        }

        return $name;
    }
}
