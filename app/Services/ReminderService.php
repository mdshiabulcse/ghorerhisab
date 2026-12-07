<?php

namespace App\Services;

use App\Enums\AccountType;
use App\Enums\NotificationEvent;
use App\Models\Account;
use App\Models\Loan;
use App\Models\Scopes\UserScope;
use App\Models\User;
use App\Notifications\TransactionAlert;
use App\Support\Bn;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Daily reminders for loan / DPS installments and credit card bills (run by the scheduler).
 */
class ReminderService
{
    /** Remind this many days before the due date, and on the day itself. */
    public const DAYS_BEFORE = 3;

    public function __construct(
        private readonly LoanService $loans,
        private readonly CardService $cards,
        private readonly NotificationSettingService $settings,
    ) {
    }

    /** @return int Number of reminders sent. */
    public function sendAll(?CarbonInterface $now = null): int
    {
        $now = Carbon::instance($now ?? now())->setTimezone(config('app.timezone'));
        $sent = 0;

        $userIds = Loan::withoutGlobalScope(UserScope::class)->open()->distinct()->pluck('user_id')
            ->merge(Account::withoutGlobalScope(UserScope::class)->where('type', AccountType::CreditCard->value)->active()->distinct()->pluck('user_id'))
            ->unique();

        User::whereIn('id', $userIds)->each(function (User $user) use ($now, &$sent) {
            $sent += $this->forUser($user, $now);
        });

        return $sent;
    }

    public function forUser(User $user, CarbonInterface $now): int
    {
        $channels = $this->settings->channelsFor($user, NotificationEvent::Due);
        if ($channels === []) {
            return 0;
        }

        $today = Carbon::instance($now)->startOfDay();
        $sent = 0;

        foreach ($this->loans->upcoming($user->id) as $item) {
            $days = (int) $today->diffInDays($item['date']->copy()->startOfDay(), false);
            if ($days < 0 || $days > self::DAYS_BEFORE) {
                continue;
            }

            $sent += $this->send($user, $channels, "loan:{$item['loan']->id}:{$item['date']->toDateString()}",
                'কিস্তি: '.$this->when($days),
                $item['loan']->shortName().' · '.Bn::money($item['amount']).' · '.Bn::shortDate($item['date']),
                route('loans.index', ['tab' => $item['loan']->kind->value]),
            );
        }

        $cards = Account::withoutGlobalScope(UserScope::class)
            ->where('user_id', $user->id)
            ->where('type', AccountType::CreditCard->value)
            ->active()
            ->get();

        foreach ($cards as $card) {
            $bill = $this->cards->bill($card, $now);
            if (! $bill || $bill['total'] === '0.00' || $bill['days_left'] < 0 || $bill['days_left'] > self::DAYS_BEFORE) {
                continue;
            }

            $name = collect([$card->card_issuer ?? $card->name, $card->card_last4 ? '•••• '.$card->card_last4 : null])->filter()->implode(' ');

            $sent += $this->send($user, $channels, "card:{$card->id}:{$bill['due_date']->toDateString()}",
                'কার্ডের বিল: '.$this->when($bill['days_left']),
                $name.' · '.Bn::money($bill['total']).' · '.Bn::shortDate($bill['due_date']),
                route('cards.show', $card->id),
            );
        }

        return $sent;
    }

    private function when(int $days): string
    {
        return $days === 0 ? 'আজ শেষ দিন' : Bn::digits($days).' দিন বাকি';
    }

    private function send(User $user, array $channels, string $key, string $title, string $body, string $url): int
    {
        if ($user->notifications()->where('data->key', $key)->exists()) {
            return 0;
        }

        $user->notify(new TransactionAlert(
            kind: 'due',
            title: $title,
            body: $body,
            transactionId: null,
            channels: $channels,
            url: $url,
            key: $key,
        ));

        return 1;
    }
}
