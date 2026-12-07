<?php

namespace App\Models;

use App\Enums\LoanKind;
use App\Enums\TransactionType;
use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Loan extends Model
{
    use BelongsToUser;

    protected $fillable = [
        'user_id', 'book_id', 'kind', 'title', 'institution', 'contact_id', 'principal', 'interest_rate',
        'installment_amount', 'installments_total', 'start_date', 'due_date',
        'opening_paid_count', 'opening_paid_amount', 'closed_at', 'note',
    ];

    protected function casts(): array
    {
        return [
            'kind' => LoanKind::class,
            'principal' => 'decimal:2',
            'interest_rate' => 'decimal:2',
            'installment_amount' => 'decimal:2',
            'installments_total' => 'integer',
            'start_date' => 'date',
            'due_date' => 'date',
            'opening_paid_count' => 'integer',
            'opening_paid_amount' => 'decimal:2',
            'closed_at' => 'datetime',
        ];
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereNull('closed_at');
    }

    /** Paid in fixed monthly installments (bank loan, EMI, DPS). */
    public function hasSchedule(): bool
    {
        return $this->installments_total > 0 && $this->installment_amount !== null;
    }

    /** Transaction type of one repayment / installment for this loan. */
    public function paymentType(): TransactionType
    {
        return match ($this->kind) {
            LoanKind::Taken => $this->hasSchedule() ? TransactionType::Emi : TransactionType::LoanRepay,
            LoanKind::Given => TransactionType::LoanReceive,
            LoanKind::Dps => TransactionType::Dps,
        };
    }

    /** "City Bank লোন", "Islami Bank DPS", "রহিম" — used in reminders and the home due box. */
    public function shortName(): string
    {
        if ($this->institution) {
            return $this->kind === LoanKind::Taken ? $this->institution.' লোন' : $this->institution.' '.$this->title;
        }

        return $this->contact?->short_name ?? $this->title;
    }
}
