<?php

namespace App\Services;

use App\Enums\AccountType;
use App\Enums\NotificationEvent;
use App\Models\Account;
use App\Models\Book;
use App\Models\NotificationSetting;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class UserSetupService
{
    public const DEFAULT_BOOK = 'ব্যক্তিগত খাতা';

    /** A new user gets one book with a ক্যাশ wallet and default notification settings. */
    public function setUp(User $user): Book
    {
        return DB::transaction(function () use ($user) {
            $book = Book::ownedBy($user)->orderBy('id')->first()
                ?? Book::create(['user_id' => $user->id, 'name' => self::DEFAULT_BOOK]);

            if (! Account::ownedBy($user)->where('book_id', $book->id)->exists()) {
                Account::create([
                    'user_id' => $user->id,
                    'book_id' => $book->id,
                    'name' => AccountType::Cash->label(),
                    'type' => AccountType::Cash,
                ]);
            }

            if (! $user->current_book_id) {
                $user->forceFill(['current_book_id' => $book->id])->save();
            }

            $this->ensureNotificationSettings($user);

            return $book;
        });
    }

    public function ensureNotificationSettings(User $user): void
    {
        $existing = NotificationSetting::ownedBy($user)->pluck('event_key')->map(fn ($k) => $k->value)->all();

        foreach (NotificationEvent::cases() as $event) {
            if (! in_array($event->value, $existing, true)) {
                NotificationSetting::create(['user_id' => $user->id, 'event_key' => $event, ...$event->defaults()]);
            }
        }
    }
}
