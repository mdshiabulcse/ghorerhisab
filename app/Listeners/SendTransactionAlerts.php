<?php

namespace App\Listeners;

use App\Enums\Direction;
use App\Enums\NotificationEvent;
use App\Events\CardLimitReached;
use App\Events\LargeTransactionCreated;
use App\Events\TransferCompleted;
use App\Models\Scopes\UserScope;
use App\Models\Transaction;
use App\Notifications\TransactionAlert;
use App\Services\NotificationSettingService;
use App\Support\Bn;

class SendTransactionAlerts
{
    public function __construct(private readonly NotificationSettingService $settings)
    {
    }

    public function handleTransfer(TransferCompleted $event): void
    {
        $txn = $this->load($event->transaction);
        $channels = $this->settings->channelsFor($txn->user, NotificationEvent::Transfer);

        if ($channels === []) {
            return;
        }

        $from = $txn->account;
        $who = $txn->contact ? $txn->contact->short_name.'কে' : $from->name.' → '.$txn->toAccount?->name;

        $body = collect([$who, $txn->purpose?->name ?? $txn->note, $from->name.' ব্যালেন্স '.Bn::money($from->balance)])
            ->filter()->implode(' · ');

        $txn->user->notify(new TransactionAlert(
            kind: 'transfer',
            title: 'ট্রান্সফার সম্পন্ন: '.Bn::money($txn->amount),
            body: $body,
            transactionId: $txn->id,
            channels: $channels,
        ));
    }

    public function handleLarge(LargeTransactionCreated $event): void
    {
        $txn = $this->load($event->transaction);
        $channels = $this->settings->channelsFor($txn->user, NotificationEvent::LargeTransaction);

        if ($channels === []) {
            return;
        }

        $isIn = $txn->direction === Direction::In;
        $detail = $txn->contact ? $txn->title() : ($txn->note ?? $txn->category?->name);

        $txn->user->notify(new TransactionAlert(
            kind: $isIn ? 'in' : 'out',
            title: ($isIn ? 'Cash In: ' : 'Cash Out: ').Bn::money($txn->amount),
            body: collect([$detail, $txn->account->name.' ওয়ালেট'])->filter()->implode(' · '),
            transactionId: $txn->id,
            channels: $channels,
        ));
    }

    public function handleCardLimit(CardLimitReached $event): void
    {
        $card = $event->card->loadMissing('user');
        $channels = $this->settings->channelsFor($card->user, NotificationEvent::Due);

        if ($channels === []) {
            return;
        }

        $card->user->notify(new TransactionAlert(
            kind: 'due',
            title: 'কার্ডের লিমিট '.Bn::digits($event->percent).'% ব্যবহার হয়েছে',
            body: collect([$card->card_issuer, $card->name, $card->card_last4 ? '•••• '.$card->card_last4 : null])->filter()->implode(' · ')
                .' · বাকি লিমিট '.Bn::money($card->available()),
            transactionId: null,
            channels: $channels,
        ));
    }

    private function load(Transaction $txn): Transaction
    {
        return Transaction::withoutGlobalScope(UserScope::class)
            ->with(['user', 'account' => fn ($q) => $q->withoutGlobalScope(UserScope::class), 'toAccount' => fn ($q) => $q->withoutGlobalScope(UserScope::class), 'contact' => fn ($q) => $q->withoutGlobalScope(UserScope::class), 'purpose', 'category'])
            ->findOrFail($txn->id);
    }
}
