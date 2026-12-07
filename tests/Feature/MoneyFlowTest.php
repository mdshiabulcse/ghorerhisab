<?php

namespace Tests\Feature;

use App\Enums\AccountType;
use App\Enums\TransactionType;
use App\Events\LargeTransactionCreated;
use App\Events\TransferCompleted;
use App\Models\Account;
use App\Models\Book;
use App\Models\Contact;
use App\Models\Transaction;
use App\Models\User;
use App\Services\StatementService;
use App\Services\TransactionService;
use App\Services\TransferService;
use App\Services\UserSetupService;
use Database\Seeders\DefaultDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class MoneyFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Book $book;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DefaultDataSeeder::class);

        $this->user = User::factory()->create();
        $this->book = app(UserSetupService::class)->setUp($this->user);
    }

    private function wallet(string $name, string $balance, AccountType $type = AccountType::Cash, ?string $limit = null): Account
    {
        return Account::create([
            'user_id' => $this->user->id, 'book_id' => $this->book->id, 'name' => $name, 'type' => $type,
            'opening_balance' => $balance, 'balance' => $balance, 'credit_limit' => $limit,
        ]);
    }

    public function test_cash_out_cannot_take_a_wallet_below_zero(): void
    {
        $bkash = $this->wallet('bKash', '1000.00', AccountType::Mfs);

        try {
            app(TransactionService::class)->cashOut($this->user, ['account_id' => $bkash->id, 'amount' => '1000.01']);
            $this->fail('Expected the cash out to be rejected.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('amount', $e->errors());
        }

        $this->assertSame('1000.00', $bkash->fresh()->balance);
        $this->assertSame(0, Transaction::withoutGlobalScopes()->count());
    }

    public function test_cash_out_endpoint_shows_bangla_error_and_keeps_balance(): void
    {
        $bkash = $this->wallet('bKash', '500.00', AccountType::Mfs);

        $this->actingAs($this->user)
            ->post(route('transactions.store'), [
                'type' => 'expense', 'amount' => '৮০০', 'account_id' => $bkash->id, 'txn_at' => '2026-12-07 10:00',
            ])
            ->assertSessionHasErrors(['amount' => 'bKash-এ যথেষ্ট টাকা নেই। ব্যালেন্স ৳ ৫০০।']);

        $this->assertSame('500.00', $bkash->fresh()->balance);
    }

    public function test_credit_card_cannot_go_past_its_limit(): void
    {
        $card = $this->wallet('City Visa', '0.00', AccountType::CreditCard, '5000.00');
        $service = app(TransactionService::class);

        $service->cashOut($this->user, ['account_id' => $card->id, 'amount' => '5000']);
        $this->assertSame('-5000.00', $card->fresh()->balance);

        $this->expectException(ValidationException::class);
        $service->cashOut($this->user, ['account_id' => $card->id, 'amount' => '0.01']);
    }

    public function test_transfer_moves_money_between_two_wallets_atomically(): void
    {
        Event::fake([TransferCompleted::class]);
        $city = $this->wallet('City Bank', '30000.00', AccountType::Bank);
        $bkash = $this->wallet('bKash', '500.00', AccountType::Mfs);

        $txn = app(TransferService::class)->toAccount($this->user, [
            'account_id' => $city->id, 'to_account_id' => $bkash->id, 'amount' => '20000.50',
        ]);

        $this->assertSame('9999.50', $city->fresh()->balance);
        $this->assertSame('20500.50', $bkash->fresh()->balance);
        $this->assertSame(TransactionType::Transfer, $txn->type);
        $this->assertMatchesRegularExpression('/^GH-\d{8}-0001$/', $txn->ref_no);
        Event::assertDispatched(TransferCompleted::class);

        try {
            app(TransferService::class)->toAccount($this->user, [
                'account_id' => $city->id, 'to_account_id' => $bkash->id, 'amount' => '10000',
            ]);
            $this->fail('Expected the transfer to be rejected.');
        } catch (ValidationException) {
        }

        $this->assertSame('9999.50', $city->fresh()->balance);
        $this->assertSame('20500.50', $bkash->fresh()->balance);
        $this->assertSame(1, Transaction::withoutGlobalScopes()->count());
    }

    public function test_update_and_delete_rebalance_the_wallets(): void
    {
        Event::fake([LargeTransactionCreated::class]);
        $cash = $this->wallet('নগদ', '1000.00');
        $service = app(TransactionService::class);

        $txn = $service->cashIn($this->user, ['account_id' => $cash->id, 'amount' => '500']);
        $this->assertSame('1500.00', $cash->fresh()->balance);

        $service->update($txn, ['type' => 'expense', 'account_id' => $cash->id, 'amount' => '200']);
        $this->assertSame('800.00', $cash->fresh()->balance);

        $service->delete($txn->fresh());
        $this->assertSame('1000.00', $cash->fresh()->balance);
        $this->assertSoftDeleted($txn);
    }

    public function test_user_a_cannot_read_or_change_user_b_transactions(): void
    {
        $cash = $this->wallet('নগদ', '1000.00');
        $txn = app(TransactionService::class)->cashIn($this->user, ['account_id' => $cash->id, 'amount' => '300', 'note' => 'গোপন']);

        $other = User::factory()->create();
        app(UserSetupService::class)->setUp($other);

        $this->actingAs($other);

        $this->assertNull(Transaction::find($txn->id));
        $this->assertFalse($other->can('view', $txn));

        $this->get(route('transactions.edit', $txn->id))->assertNotFound();
        $this->put(route('transactions.update', $txn->id), ['type' => 'income', 'amount' => '1', 'account_id' => $cash->id, 'txn_at' => now()])->assertNotFound();
        $this->delete(route('transactions.destroy', $txn->id))->assertNotFound();
        $this->get(route('statement.index'))->assertOk()->assertDontSee('গোপন');

        $this->assertSame('1300.00', $cash->fresh()->balance);
    }

    public function test_user_cannot_spend_from_another_users_wallet(): void
    {
        $cash = $this->wallet('নগদ', '1000.00');
        $other = User::factory()->create();
        app(UserSetupService::class)->setUp($other);

        $this->actingAs($other)
            ->post(route('transactions.store'), ['type' => 'expense', 'amount' => '100', 'account_id' => $cash->id, 'txn_at' => now()])
            ->assertSessionHasErrors('account_id');

        $this->assertSame('1000.00', $cash->fresh()->balance);
    }

    public function test_statement_running_balance_is_correct(): void
    {
        Event::fake([TransferCompleted::class, LargeTransactionCreated::class]);
        $cash = $this->wallet('নগদ', '10000.00');
        $bank = $this->wallet('ব্যাংক', '0.00', AccountType::Bank);
        $abba = Contact::create(['user_id' => $this->user->id, 'name' => 'আব্বা']);
        $txns = app(TransactionService::class);

        $txns->cashOut($this->user, ['account_id' => $cash->id, 'amount' => '1000', 'txn_at' => '2026-11-30 10:00']);
        $txns->cashIn($this->user, ['account_id' => $bank->id, 'amount' => '50000', 'txn_at' => '2026-12-01 10:00']);
        app(TransferService::class)->toAccount($this->user, ['account_id' => $bank->id, 'to_account_id' => $cash->id, 'amount' => '5000', 'txn_at' => '2026-12-01 12:00']);
        app(TransferService::class)->toContact($this->user, ['account_id' => $cash->id, 'contact_id' => $abba->id, 'amount' => '2000', 'txn_at' => '2026-12-02 20:00']);
        $txns->cashOut($this->user, ['account_id' => $bank->id, 'amount' => '3000.50', 'txn_at' => '2026-12-03 09:00']);

        $statement = app(StatementService::class)->forPeriod($this->book, Carbon::parse('2026-12-01'), Carbon::parse('2026-12-07 23:59:59'));

        $this->assertSame('9000.00', $statement['opening']);
        $this->assertSame('50000.00', $statement['totalIn']);
        $this->assertSame('5000.50', $statement['totalOut']);
        $this->assertSame('53999.50', $statement['closing']);
        $this->assertSame(['59000.00', '57000.00', '53999.50'], array_column($statement['rows'], 'running'));

        $cashOnly = app(StatementService::class)->forPeriod($this->book, Carbon::parse('2026-12-01'), Carbon::parse('2026-12-07 23:59:59'), ['account_id' => $cash->id]);
        $this->assertSame('9000.00', $cashOnly['opening']);
        $this->assertSame(['14000.00', '12000.00'], array_column($cashOnly['rows'], 'running'));
        $this->assertSame((string) $cash->fresh()->balance, $cashOnly['closing']);
    }
}
