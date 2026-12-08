<?php

namespace App\Models;

use App\Enums\Direction;
use App\Enums\TransactionType;
use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Transaction extends Model
{
    use BelongsToUser, SoftDeletes;

    protected $fillable = [
        'user_id', 'book_id', 'ref_no', 'client_uuid', 'direction', 'type', 'account_id', 'to_account_id',
        'contact_id', 'category_id', 'purpose_id', 'loan_id', 'amount', 'txn_at', 'note', 'attachment',
    ];

    protected function casts(): array
    {
        return [
            'direction' => Direction::class,
            'type' => TransactionType::class,
            'amount' => 'decimal:2',
            'txn_at' => 'datetime',
        ];
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function toAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'to_account_id');
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class)->withoutGlobalScopes();
    }

    public function purpose(): BelongsTo
    {
        return $this->belongsTo(Purpose::class)->withoutGlobalScopes();
    }

    public function loan(): BelongsTo
    {
        return $this->belongsTo(Loan::class);
    }

    /** Transfers between two of the user's own wallets do not change the book's total. */
    public function isOwnTransfer(): bool
    {
        return $this->to_account_id !== null;
    }

    public function scopeExcludingOwnTransfers(Builder $query): Builder
    {
        return $query->whereNull($this->qualifyColumn('to_account_id'));
    }

    /** Row title as shown in the design: "আব্বা · ওষুধ", "মাসিক বেতন", "City Bank → bKash". */
    public function title(): string
    {
        if ($this->contact) {
            $detail = $this->purpose?->name ?? $this->note ?? $this->category?->name;

            return $detail ? $this->contact->short_name.' · '.$detail : $this->contact->short_name;
        }

        if ($this->type === TransactionType::CardPayment && $this->toAccount) {
            return 'কার্ডের বিল · '.$this->toAccount->name;
        }

        if ($this->isOwnTransfer() && $this->account && $this->toAccount) {
            return $this->account->name.' → '.$this->toAccount->name;
        }

        return $this->note ?? $this->category?->name ?? $this->type->label();
    }
}
