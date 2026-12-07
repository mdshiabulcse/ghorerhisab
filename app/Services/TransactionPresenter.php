<?php

namespace App\Services;

use App\Models\Transaction;

final class TransactionPresenter
{
    /** Row for lists: own-wallet transfers have direction null (shown without + / −). */
    public static function row(Transaction $txn): array
    {
        return [
            'id' => $txn->id,
            'ref_no' => $txn->ref_no,
            'title' => $txn->title(),
            'avatar' => $txn->contact?->short_name ?? $txn->category?->name ?? $txn->title(),
            'wallet' => $txn->account?->name,
            'txn_at' => $txn->txn_at->toIso8601String(),
            'amount' => (string) $txn->amount,
            'direction' => $txn->isOwnTransfer() ? null : $txn->direction->value,
        ];
    }
}
