<?php

namespace App\Models;

use App\Enums\AccountType;
use App\Models\Concerns\BelongsToUser;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Account extends Model
{
    use BelongsToUser;

    protected $fillable = [
        'user_id', 'book_id', 'name', 'type', 'opening_balance', 'balance',
        'credit_limit', 'card_issuer', 'card_last4', 'statement_day', 'due_day', 'is_active', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'type' => AccountType::class,
            'opening_balance' => 'decimal:2',
            'balance' => 'decimal:2',
            'credit_limit' => 'decimal:2',
            'is_active' => 'boolean',
            'statement_day' => 'integer',
            'due_day' => 'integer',
        ];
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function incomingTransfers(): HasMany
    {
        return $this->hasMany(Transaction::class, 'to_account_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    public function isCreditCard(): bool
    {
        return $this->type === AccountType::CreditCard;
    }

    /** Lowest balance allowed: 0 for cash/bank/mfs, −limit for credit cards. */
    public function minimumBalance(): string
    {
        return $this->isCreditCard() ? Money::mul((string) ($this->credit_limit ?? '0'), -1) : '0.00';
    }

    /** Amount owed on a credit card (positive), 0 for other accounts. */
    public function used(): string
    {
        return $this->isCreditCard() && Money::isNegative((string) $this->balance)
            ? Money::abs((string) $this->balance)
            : '0.00';
    }

    /** Money that can still be spent from this account. */
    public function available(): string
    {
        return Money::sub((string) $this->balance, $this->minimumBalance());
    }

    public function hasTransactions(): bool
    {
        return Transaction::withTrashed()->withoutGlobalScopes()
            ->where(fn ($q) => $q->where('account_id', $this->id)->orWhere('to_account_id', $this->id))
            ->exists();
    }
}
