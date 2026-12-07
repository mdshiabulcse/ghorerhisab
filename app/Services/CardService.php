<?php

namespace App\Services;

use App\Enums\AccountType;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\Book;
use App\Models\Scopes\UserScope;
use App\Models\Transaction;
use App\Support\Bn;
use App\Support\Money;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class CardService
{
    /** Usage share that triggers the "limit almost used" alert. */
    public const ALERT_PERCENT = 80;

    private const MIN_PAYMENT_PERCENT = '0.05';

    private const MIN_PAYMENT_FLOOR = '500.00';

    /** @return Collection<int, Account> */
    public function cards(Book $book): Collection
    {
        return Account::withoutGlobalScope(UserScope::class)
            ->where('user_id', $book->user_id)
            ->where('book_id', $book->id)
            ->where('type', AccountType::CreditCard->value)
            ->active()
            ->ordered()
            ->get();
    }

    public function usagePercent(Account $card): int
    {
        return Money::percent($card->used(), (string) ($card->credit_limit ?? '0'));
    }

    /**
     * Bill of the last closed statement: what the card owed at the statement day, less card payments since.
     * Refunds after the statement day lower the next bill, not this one.
     *
     * @return array{label: string, total: string, minimum: string, due_date: Carbon, days_left: int}|null
     */
    public function bill(Account $card, ?CarbonInterface $now = null): ?array
    {
        if (! $card->statement_day || ! $card->due_day) {
            return null;
        }

        $now = Carbon::instance($now ?? now())->setTimezone(config('app.timezone'));
        $close = $this->dayIn($now, $card->statement_day);
        if ($close->gt($now)) {
            $close = $this->dayIn($now->copy()->subMonthNoOverflow(), $card->statement_day);
        }
        $close = $close->endOfDay();

        $due = $this->dayIn($close, $card->due_day)->startOfDay();
        if ($due->lte($close)) {
            $due = $this->dayIn($close->copy()->addMonthNoOverflow(), $card->due_day)->startOfDay();
        }

        $balanceAtClose = Money::add((string) $card->opening_balance, $this->movementUntil($card, $close));
        $owed = Money::isNegative($balanceAtClose) ? Money::abs($balanceAtClose) : '0.00';

        $paidSince = Money::normalize((string) Transaction::withoutGlobalScope(UserScope::class)
            ->where('user_id', $card->user_id)
            ->where('to_account_id', $card->id)
            ->where('type', TransactionType::CardPayment->value)
            ->where('txn_at', '>', $close)
            ->sum('amount'));

        $total = Money::sub($owed, $paidSince);
        $total = Money::isNegative($total) ? '0.00' : $total;

        $minimum = bcmul($total, self::MIN_PAYMENT_PERCENT, 0);
        $minimum = Money::cmp($total, self::MIN_PAYMENT_FLOOR) <= 0
            ? $total
            : (Money::cmp($minimum, self::MIN_PAYMENT_FLOOR) < 0 ? self::MIN_PAYMENT_FLOOR : Money::normalize($minimum));

        return [
            'label' => $this->possessive(Bn::MONTHS[$close->month]).' বিল',
            'total' => $total,
            'minimum' => $minimum,
            'due_date' => $due,
            'days_left' => (int) $now->copy()->startOfDay()->diffInDays($due, false),
        ];
    }

    /** Latest transactions on the card, newest first. */
    public function recent(Account $card, int $limit = 5): array
    {
        return Transaction::withoutGlobalScope(UserScope::class)
            ->where('user_id', $card->user_id)
            ->where(fn ($q) => $q->where('account_id', $card->id)->orWhere('to_account_id', $card->id))
            ->with(['account', 'toAccount', 'contact', 'category', 'purpose'])
            ->orderByDesc('txn_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->map(fn (Transaction $t) => [
                'id' => $t->id,
                'title' => $t->type === TransactionType::CardPayment ? 'বিল পরিশোধ · '.$t->account?->name : $t->title(),
                'date' => Bn::date($t->txn_at, ! $t->txn_at->isCurrentYear()),
                'amount' => (string) $t->amount,
                'direction' => $t->to_account_id === $card->id || $t->direction->value === 'in' ? 'in' : 'out',
            ])
            ->all();
    }

    /** Signed change to the card balance from transactions up to $until. */
    private function movementUntil(Account $card, CarbonInterface $until): string
    {
        $value = Transaction::withoutGlobalScope(UserScope::class)
            ->where('user_id', $card->user_id)
            ->where('txn_at', '<=', $until)
            ->where(fn ($q) => $q->where('account_id', $card->id)->orWhere('to_account_id', $card->id))
            ->selectRaw(
                "COALESCE(SUM(CASE WHEN to_account_id = ? THEN amount WHEN direction = 'in' THEN amount ELSE -amount END), 0) AS total",
                [$card->id]
            )
            ->value('total');

        return Money::normalize((string) $value);
    }

    private function dayIn(CarbonInterface $month, int $day): Carbon
    {
        $date = Carbon::instance($month)->copy()->startOfMonth();

        return $date->day(min($day, $date->daysInMonth));
    }

    /** "নভেম্বর" → "নভেম্বরের", "জানুয়ারি" → "জানুয়ারির", "মে" → "মের". */
    private function possessive(string $month): string
    {
        return preg_match('/[\x{09BE}-\x{09CC}]$/u', $month) || str_ends_with($month, 'ই') ? $month.'র' : $month.'ের';
    }
}
