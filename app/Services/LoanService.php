<?php

namespace App\Services;

use App\Enums\Direction;
use App\Enums\LoanKind;
use App\Enums\TransactionType;
use App\Models\Book;
use App\Models\Category;
use App\Models\Loan;
use App\Models\Scopes\UserScope;
use App\Models\Transaction;
use App\Models\User;
use App\Support\Bn;
use App\Support\Money;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Loans taken, loans given and DPS / savings schemes.
 * Progress is worked out from the linked transactions, so editing or deleting a payment in the
 * statement keeps the loan correct without extra bookkeeping.
 */
class LoanService
{
    public function __construct(private readonly TransactionService $transactions)
    {
    }

    public function create(User $user, Book $book, array $data): Loan
    {
        return DB::transaction(function () use ($user, $book, $data) {
            $kind = LoanKind::from($data['kind']);

            $loan = Loan::create([
                ...$this->attributes($kind, $data),
                'user_id' => $user->id,
                'book_id' => $book->id,
                'kind' => $kind,
            ]);

            // Hand loans can record the money changing hands at the same time.
            if (! empty($data['account_id']) && $kind !== LoanKind::Dps) {
                $type = $kind === LoanKind::Given ? TransactionType::LoanGiven : TransactionType::LoanTaken;

                $this->transactions->record($user, $type, [
                    'account_id' => $data['account_id'],
                    'amount' => $loan->principal,
                    'txn_at' => $loan->start_date->copy()->setTimeFrom(now()),
                    'contact_id' => $loan->contact_id,
                    'category_id' => $this->categoryFor($user, $type),
                    'loan_id' => $loan->id,
                    'note' => $loan->institution ? $loan->institution.' · '.$loan->title : null,
                ]);
            }

            return $loan;
        });
    }

    public function update(Loan $loan, array $data): Loan
    {
        $attributes = $this->attributes($loan->kind, $data);

        if (array_key_exists('closed', $data)) {
            $attributes['closed_at'] = $data['closed'] ? ($loan->closed_at ?? now()) : null;
        }

        $loan->update($attributes);

        return $loan;
    }

    public function delete(Loan $loan): void
    {
        if (Transaction::withTrashed()->withoutGlobalScope(UserScope::class)->where('loan_id', $loan->id)->exists()) {
            throw ValidationException::withMessages(['loan' => 'এই লোনের সাথে লেনদেন আছে, তাই মুছে ফেলা যাবে না। চাইলে "শেষ হয়েছে" চিহ্ন দিন।']);
        }

        $loan->delete();
    }

    /**
     * One installment / repayment. The loan row is locked so two taps cannot both pay the last installment.
     */
    public function pay(User $user, Loan $loan, array $data): Transaction
    {
        return DB::transaction(function () use ($user, $loan, $data) {
            $loan = Loan::withoutGlobalScopes()->whereKey($loan->id)->where('user_id', $user->id)->lockForUpdate()->firstOrFail();
            $state = $this->state($loan, $this->payments(collect([$loan]))->get($loan->id));

            if ($state['finished']) {
                throw ValidationException::withMessages(['amount' => 'এই হিসাব শেষ হয়ে গেছে।']);
            }

            $amount = Money::normalize($data['amount'] ?? '0');

            if ($state['limit'] !== null && Money::cmp($amount, $state['limit']) > 0) {
                throw ValidationException::withMessages(['amount' => 'বাকি আছে '.Bn::money($state['limit']).', এর বেশি দেওয়া যাবে না।']);
            }

            $type = $loan->paymentType();

            $txn = $this->transactions->record($user, $type, [
                'account_id' => $data['account_id'],
                'amount' => $amount,
                'txn_at' => $data['txn_at'] ?? now(),
                'contact_id' => $loan->contact_id,
                'category_id' => $this->categoryFor($user, $type),
                'loan_id' => $loan->id,
                'note' => $data['note'] ?? $loan->shortName(),
            ]);

            $after = $this->state($loan, $this->payments(collect([$loan]))->get($loan->id));
            if ($after['finished']) {
                $loan->update(['closed_at' => now()]);
            }

            return $txn;
        });
    }

    /** @return array{owed: string, assets: string, loans: list<array<string, mixed>>} */
    public function forBook(Book $book): array
    {
        $loans = Loan::withoutGlobalScope(UserScope::class)
            ->where('user_id', $book->user_id)
            ->where('book_id', $book->id)
            ->with(['contact' => fn ($q) => $q->withoutGlobalScope(UserScope::class)->with('relationType')])
            ->orderByRaw('closed_at IS NOT NULL')
            ->orderBy('id')
            ->get();

        $payments = $this->payments($loans);
        $owed = '0.00';
        $assets = '0.00';
        $rows = [];

        foreach ($loans as $loan) {
            $state = $this->state($loan, $payments->get($loan->id));

            if (! $loan->closed_at) {
                match ($loan->kind) {
                    LoanKind::Taken => $owed = Money::add($owed, $state['remaining']),
                    LoanKind::Given => $assets = Money::add($assets, $state['remaining']),
                    LoanKind::Dps => $assets = Money::add($assets, $state['paid_amount']),
                };
            }

            $rows[] = $this->present($loan, $state);
        }

        return ['owed' => $owed, 'assets' => $assets, 'loans' => $rows];
    }

    /**
     * Installments due this month (or already late) for the home screen box.
     *
     * @return array{count: int, total: string, next: string}|null
     */
    public function dueSummary(Book $book, ?CarbonInterface $now = null): ?array
    {
        $now ??= now();

        $due = $this->upcoming($book->user_id, $book->id)
            ->filter(fn (array $item) => $item['date']->lte($now->copy()->endOfMonth()))
            ->sortBy(fn (array $item) => $item['date']->timestamp)
            ->values();

        if ($due->isEmpty()) {
            return null;
        }

        $next = $due->first();

        return [
            'count' => $due->count(),
            'total' => Money::sum($due->pluck('amount')),
            'next' => $next['loan']->shortName().', '.Bn::date($next['date'], false),
        ];
    }

    /**
     * Open scheduled loans with their next installment date.
     *
     * @return Collection<int, array{loan: Loan, date: Carbon, amount: string}>
     */
    public function upcoming(int $userId, ?int $bookId = null): Collection
    {
        $loans = Loan::withoutGlobalScope(UserScope::class)
            ->where('user_id', $userId)
            ->when($bookId, fn ($q) => $q->where('book_id', $bookId))
            ->open()
            ->whereNotNull('installments_total')
            ->with(['contact' => fn ($q) => $q->withoutGlobalScope(UserScope::class)])
            ->get()
            ->filter(fn (Loan $l) => $l->hasSchedule());

        $payments = $this->payments($loans);

        return $loans->map(function (Loan $loan) use ($payments) {
            $state = $this->state($loan, $payments->get($loan->id));

            return $state['next_due'] && ! $state['finished']
                ? ['loan' => $loan, 'date' => $state['next_due'], 'amount' => (string) $loan->installment_amount]
                : null;
        })->filter()->values();
    }

    /**
     * Count and sum of repayments per loan (only the loan's own payment type, not the money lent or borrowed).
     *
     * @param  Collection<int, Loan>  $loans
     * @return Collection<int, object{count: int, total: string}>
     */
    private function payments(Collection $loans): Collection
    {
        if ($loans->isEmpty()) {
            return collect();
        }

        $rows = Transaction::withoutGlobalScope(UserScope::class)
            ->whereIn('loan_id', $loans->pluck('id'))
            ->groupBy('loan_id', 'type')
            ->select('loan_id', 'type', DB::raw('COUNT(*) AS cnt'), DB::raw('SUM(amount) AS total'))
            ->get();

        return $loans->mapWithKeys(function (Loan $loan) use ($rows) {
            $row = $rows->first(fn ($r) => $r->loan_id === $loan->id && $r->type === $loan->paymentType());

            return [$loan->id => (object) [
                'count' => (int) ($row->cnt ?? 0),
                'total' => Money::normalize((string) ($row->total ?? '0')),
            ]];
        });
    }

    /**
     * @return array{paid_count: int, paid_amount: string, remaining: string, limit: ?string, next_due: ?Carbon, finished: bool}
     */
    private function state(Loan $loan, ?object $payments): array
    {
        $paidCount = $loan->opening_paid_count + ($payments->count ?? 0);
        $paidAmount = Money::add((string) $loan->opening_paid_amount, $payments->total ?? '0');
        $principal = (string) $loan->principal;

        if ($loan->kind === LoanKind::Dps) {
            $finished = $loan->hasSchedule() && $paidCount >= $loan->installments_total;

            return [
                'paid_count' => $paidCount,
                'paid_amount' => $paidAmount,
                'remaining' => $this->floor0(Money::sub($principal, $paidAmount)),
                'limit' => null,
                'next_due' => $finished ? null : $this->nextDue($loan, $paidCount),
                'finished' => $finished || (bool) $loan->closed_at,
            ];
        }

        if ($loan->hasSchedule()) {
            $remaining = Money::cmp((string) ($loan->interest_rate ?? '0'), '0') > 0
                ? $this->amortizedBalance($principal, (string) $loan->interest_rate, (string) $loan->installment_amount, $paidCount)
                : $this->floor0(Money::sub($principal, $paidAmount));
            $finished = $paidCount >= $loan->installments_total || Money::cmp($remaining, '0') <= 0;

            return [
                'paid_count' => $paidCount,
                'paid_amount' => $paidAmount,
                'remaining' => $finished ? '0.00' : $remaining,
                'limit' => null,
                'next_due' => $finished ? null : $this->nextDue($loan, $paidCount),
                'finished' => $finished || (bool) $loan->closed_at,
            ];
        }

        $remaining = $this->floor0(Money::sub($principal, $paidAmount));

        return [
            'paid_count' => $paidCount,
            'paid_amount' => $paidAmount,
            'remaining' => $remaining,
            'limit' => $remaining,
            'next_due' => null,
            'finished' => Money::cmp($remaining, '0') <= 0 || (bool) $loan->closed_at,
        ];
    }

    /** Principal left after $paid equal monthly installments (reducing balance), rounded to whole taka. */
    private function amortizedBalance(string $principal, string $yearlyRate, string $emi, int $paid): string
    {
        $scale = 12;
        $r = bcdiv($yearlyRate, '1200', $scale);
        $growth = bcpow(bcadd('1', $r, $scale), (string) $paid, $scale);

        $balance = bcsub(
            bcmul($principal, $growth, $scale),
            bcmul($emi, bcdiv(bcsub($growth, '1', $scale), $r, $scale), $scale),
            $scale
        );

        if (bccomp($balance, '0', $scale) <= 0) {
            return '0.00';
        }

        return bcadd(bcadd($balance, '0.5', 0), '0', 2);
    }

    private function nextDue(Loan $loan, int $paidCount): Carbon
    {
        return $loan->start_date->copy()->addMonthsNoOverflow($paidCount);
    }

    private function floor0(string $amount): string
    {
        return Money::isNegative($amount) ? '0.00' : $amount;
    }

    /** Ready-to-show card for the loans screen. */
    private function present(Loan $loan, array $state): array
    {
        $scheduled = $loan->hasSchedule();
        $total = $loan->installments_total;
        $today = now()->startOfDay();

        $title = match (true) {
            (bool) $loan->institution => $loan->institution.' · '.$loan->title,
            (bool) $loan->contact => $loan->contact->relationType && $loan->contact->relationType->name !== $loan->contact->short_name
                ? $loan->contact->short_name.' ('.$loan->contact->relationType->name.')'
                : $loan->contact->name,
            default => $loan->title,
        };

        $rate = Money::cmp((string) ($loan->interest_rate ?? '0'), '0') > 0 ? Bn::digits(rtrim(rtrim((string) $loan->interest_rate, '0'), '.')).'%' : null;

        $sub = match (true) {
            $loan->kind === LoanKind::Dps => collect([
                $scheduled ? 'মাসে '.Bn::money($loan->installment_amount) : null,
                $total ? Bn::digits($total).' মাস' : null,
                $rate ? $rate.' মুনাফা' : null,
            ])->filter()->implode(' · '),
            $scheduled => collect([Bn::money($loan->principal), $rate ?? 'সুদ নেই', Bn::digits($total).' মাস'])->implode(' · '),
            default => ($loan->institution ? Bn::money($loan->principal) : 'হাতে ধার').' · '.($rate ? $rate.' সুদ' : 'সুদ নেই'),
        };

        $status = match (true) {
            (bool) $loan->closed_at || $state['finished'] => ['label' => 'শেষ', 'tone' => 'in'],
            $state['next_due'] && $state['next_due']->lt($today) => ['label' => 'বকেয়া', 'tone' => 'out'],
            $loan->due_date && $loan->due_date->lt($today) => ['label' => 'মেয়াদ পার', 'tone' => 'out'],
            $loan->kind === LoanKind::Taken => ['label' => $scheduled ? 'চলমান' : 'বাকি', 'tone' => 'out'],
            $loan->kind === LoanKind::Given => ['label' => 'পাওনা', 'tone' => 'gold'],
            default => ['label' => 'চলমান', 'tone' => 'in'],
        };

        if ($scheduled) {
            $verb = $loan->kind === LoanKind::Dps ? 'জমা' : 'দেওয়া';
            $progress = [
                'label' => Bn::digits(min($state['paid_count'], $total)).' / '.Bn::digits($total).' কিস্তি '.$verb,
                'percent' => (int) floor(min($state['paid_count'], $total) * 100 / $total),
            ];
        } else {
            $verb = $loan->kind === LoanKind::Given ? 'ফেরত পেয়েছি' : 'ফেরত দেওয়া';
            $progress = [
                'label' => Bn::money(Money::sub((string) $loan->principal, $state['remaining'])).' / '.Bn::number($loan->principal).' '.$verb,
                'percent' => Money::percent(Money::sub((string) $loan->principal, $state['remaining']), (string) $loan->principal),
            ];
        }

        $cells = $scheduled
            ? [
                [
                    'label' => $state['next_due'] ? 'পরের কিস্তি · '.Bn::shortDate($state['next_due']) : 'পরের কিস্তি',
                    'value' => $state['next_due'] ? Bn::money($loan->installment_amount) : 'নেই',
                ],
                $loan->kind === LoanKind::Dps
                    ? ['label' => 'জমা হয়েছে', 'value' => Bn::money($state['paid_amount'])]
                    : ['label' => 'বাকি আসল', 'value' => Bn::money($state['remaining'])],
            ]
            : [
                ['label' => 'ফেরতের তারিখ', 'value' => $loan->due_date ? Bn::date($loan->due_date) : 'ঠিক হয়নি'],
                ['label' => 'বাকি', 'value' => Bn::money($state['remaining'])],
            ];

        $action = match (true) {
            $loan->kind === LoanKind::Dps => 'কিস্তি জমা দিন',
            $loan->kind === LoanKind::Given => 'ফেরত পেয়েছি',
            $scheduled => 'কিস্তি দিন',
            default => 'ফেরত দিন',
        };

        $badgeSource = $loan->institution ?? $loan->contact?->short_name ?? $loan->title;

        return [
            'id' => $loan->id,
            'kind' => $loan->kind->value,
            'title' => $title,
            'sub' => $sub,
            'badge' => preg_match('/^[A-Za-z]/', $badgeSource) ? $this->latinInitials($badgeSource) : null,
            'badge_name' => $badgeSource,
            'status' => $status,
            'progress' => $progress,
            'cells' => $cells,
            'action' => $action,
            'accent' => match ($loan->kind) {
                LoanKind::Taken => 'out',
                LoanKind::Given => 'in',
                LoanKind::Dps => 'brand',
            },
            'finished' => $state['finished'],
            'pay_amount' => $scheduled ? (string) $loan->installment_amount : $state['remaining'],
            'pay_direction' => $loan->paymentType()->direction() === Direction::In ? 'in' : 'out',
        ];
    }

    private function latinInitials(string $name): string
    {
        $words = preg_split('/\s+/', trim($name)) ?: [];

        return strtoupper(implode('', array_map(fn ($w) => mb_substr($w, 0, 1), array_slice($words, 0, 2))));
    }

    private function categoryFor(User $user, TransactionType $type): ?int
    {
        return Category::withoutGlobalScopes()
            ->where(fn ($q) => $q->whereNull('user_id')->orWhere('user_id', $user->id))
            ->where('txn_type', $type->value)
            ->orderByRaw('user_id IS NULL')
            ->value('id');
    }

    private function attributes(LoanKind $kind, array $data): array
    {
        $installment = filled($data['installment_amount'] ?? null) ? Money::normalize($data['installment_amount']) : null;
        $count = filled($data['installments_total'] ?? null) ? (int) $data['installments_total'] : null;
        $principal = filled($data['principal'] ?? null) ? Money::normalize($data['principal']) : null;

        if ($kind === LoanKind::Dps) {
            if (! $installment || ! $count) {
                throw ValidationException::withMessages(['installment_amount' => 'মাসিক কিস্তি ও মোট মাস লিখুন।']);
            }
            $principal ??= Money::mul($installment, $count);
        }

        if ($principal === null || Money::cmp($principal, '0') <= 0) {
            throw ValidationException::withMessages(['principal' => 'টাকার পরিমাণ লিখুন।']);
        }

        if ($kind !== LoanKind::Dps && empty($data['contact_id']) && blank($data['institution'] ?? null)) {
            throw ValidationException::withMessages(['contact_id' => 'কার কাছ থেকে / কাকে — একজন মানুষ বা প্রতিষ্ঠানের নাম দিন।']);
        }

        return [
            'title' => trim($data['title'] ?? '') ?: ($kind === LoanKind::Dps ? 'DPS' : ($kind === LoanKind::Taken ? 'লোন' : 'ধার')),
            'institution' => filled($data['institution'] ?? null) ? trim($data['institution']) : null,
            'contact_id' => $data['contact_id'] ?? null,
            'principal' => $principal,
            'interest_rate' => filled($data['interest_rate'] ?? null) ? $data['interest_rate'] : null,
            'installment_amount' => $count ? $installment : null,
            'installments_total' => $installment ? $count : null,
            'start_date' => Carbon::parse($data['start_date']),
            'due_date' => filled($data['due_date'] ?? null) ? Carbon::parse($data['due_date']) : null,
            'opening_paid_count' => (int) ($data['opening_paid_count'] ?? 0),
            'opening_paid_amount' => Money::normalize($data['opening_paid_amount'] ?? '0'),
            'note' => filled($data['note'] ?? null) ? trim($data['note']) : null,
        ];
    }
}
