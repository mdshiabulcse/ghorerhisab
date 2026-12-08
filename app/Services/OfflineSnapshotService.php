<?php

namespace App\Services;

use App\Models\User;

class OfflineSnapshotService
{
    public function __construct(
        private readonly BookService $books,
        private readonly DashboardService $dashboard,
        private readonly EntryOptionsService $options,
    ) {
    }

    public function forUser(User $user): array
    {
        $book = $this->books->current($user);
        $dash = $this->dashboard->forBook($book);
        $opts = $this->options->forUser($user, $book);

        return [
            'saved_at' => now()->toIso8601String(),
            'user' => ['id' => $user->id, 'name' => $user->name],
            'book' => ['id' => $book->id, 'name' => $book->name],
            'totalBalance' => $dash['totalBalance'],
            'monthIn' => $dash['monthIn'],
            'monthOut' => $dash['monthOut'],
            'wallets' => $dash['wallets'],
            'recent' => $dash['recent'],
            'dueSummary' => $dash['dueSummary'],
            'entry' => [
                'chips' => $opts['chips'],
                'expenseCategories' => $opts['expenseCategories'],
                'contacts' => $opts['contacts'],
                'purposes' => $opts['purposes'],
                'wallets' => $opts['wallets'],
                'cards' => $opts['cards'],
            ],
        ];
    }
}
