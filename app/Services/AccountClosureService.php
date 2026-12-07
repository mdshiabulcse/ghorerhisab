<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class AccountClosureService
{
    /** Deletes the user and everything they own. Transactions go first because they block wallet deletion. */
    public function close(User $user): void
    {
        DB::transaction(function () use ($user) {
            $user->forceFill(['current_book_id' => null])->save();

            Transaction::ownedBy($user)->withTrashed()->forceDelete();

            $user->delete();
        });

        Storage::disk('local')->deleteDirectory("attachments/{$user->id}");
    }
}
