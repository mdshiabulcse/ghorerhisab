<?php

namespace Tests\Feature;

use App\Enums\AccountType;
use App\Enums\NotificationEvent;
use App\Enums\TransactionType;
use App\Events\TransferCompleted;
use App\Listeners\SendTransactionAlerts;
use App\Models\Account;
use App\Models\Book;
use App\Models\Transaction;
use App\Models\User;
use App\Notifications\TransactionAlert;
use App\Services\NotificationSettingService;
use App\Services\UserSetupService;
use Database\Seeders\DefaultDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class UserNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_flash_success_is_shared_after_redirect(): void
    {
        $this->seed(DefaultDataSeeder::class);
        $user = User::factory()->create();
        app(UserSetupService::class)->setUp($user);

        $this->actingAs($user)
            ->from(route('notifications.index'))
            ->post(route('notifications.read-all'))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('flash.success', 'সব নোটিফিকেশন পড়া হয়েছে।')
                ->where('flash.error', null));
    }

    public function test_transfer_alert_goes_only_to_owner_user(): void
    {
        Notification::fake();
        $this->seed(DefaultDataSeeder::class);

        $owner = User::factory()->create(['email' => 'owner@example.com', 'phone' => '01710000001']);
        $other = User::factory()->create(['email' => 'other@example.com', 'phone' => '01710000002']);
        app(UserSetupService::class)->setUp($owner);
        app(UserSetupService::class)->setUp($other);

        $book = Book::query()->where('user_id', $owner->id)->firstOrFail();
        $from = Account::query()->where('user_id', $owner->id)->firstOrFail();
        $to = Account::create([
            'user_id' => $owner->id,
            'book_id' => $book->id,
            'name' => 'bKash',
            'type' => AccountType::Mfs,
            'opening_balance' => '0',
            'balance' => '0',
        ]);

        $txn = Transaction::query()->create([
            'user_id' => $owner->id,
            'book_id' => $book->id,
            'ref_no' => 'T-N1',
            'direction' => 'out',
            'type' => TransactionType::Transfer->value,
            'account_id' => $from->id,
            'to_account_id' => $to->id,
            'amount' => '100.00',
            'txn_at' => now(),
        ]);

        app(SendTransactionAlerts::class)->handleTransfer(new TransferCompleted($txn));

        Notification::assertSentTo($owner, TransactionAlert::class);
        Notification::assertNotSentTo($other, TransactionAlert::class);
    }

    public function test_user_can_toggle_own_notification_settings_only(): void
    {
        $this->seed(DefaultDataSeeder::class);
        $user = User::factory()->create();
        $other = User::factory()->create(['email' => 'b@example.com', 'phone' => '01710000009']);
        app(UserSetupService::class)->setUp($user);
        app(UserSetupService::class)->setUp($other);

        $this->actingAs($user)
            ->patch(route('notifications.settings'), [
                'key' => NotificationEvent::Transfer->value,
                'channel' => 'email',
                'enabled' => false,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $mine = app(NotificationSettingService::class)->channelsFor($user, NotificationEvent::Transfer);
        $theirs = app(NotificationSettingService::class)->channelsFor($other, NotificationEvent::Transfer);

        $this->assertSame(['database'], $mine);
        $this->assertContains('mail', $theirs);
        $this->assertContains('database', $theirs);
    }
}
