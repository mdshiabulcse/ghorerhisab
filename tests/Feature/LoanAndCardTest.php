<?php

namespace Tests\Feature;

use App\Enums\AccountType;
use App\Enums\LoanKind;
use App\Enums\TransactionType;
use App\Events\CardLimitReached;
use App\Models\Account;
use App\Models\Book;
use App\Models\Contact;
use App\Models\Loan;
use App\Models\Transaction;
use App\Models\User;
use App\Services\CardService;
use App\Services\LoanService;
use App\Services\ReminderService;
use App\Services\StatementService;
use App\Services\TransactionService;
use App\Services\UserSetupService;
use Database\Seeders\DefaultDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class LoanAndCardTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Book $book;

    private Account $cash;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DefaultDataSeeder::class);

        $this->user = User::factory()->create();
        $this->book = app(UserSetupService::class)->setUp($this->user);
        $this->cash = Account::withoutGlobalScopes()->where('book_id', $this->book->id)->firstOrFail();
        $this->cash->update(['opening_balance' => '50000', 'balance' => '50000']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function card(string $limit = '100000'): Account
    {
        return Account::create([
            'user_id' => $this->user->id, 'book_id' => $this->book->id, 'name' => 'Amex', 'type' => AccountType::CreditCard,
            'opening_balance' => '0', 'balance' => '0', 'credit_limit' => $limit, 'card_issuer' => 'City Bank',
            'card_last4' => '4521', 'statement_day' => 25, 'due_day' => 10,
        ]);
    }

    public function test_hand_loan_records_money_and_cannot_be_overpaid(): void
    {
        $rahim = Contact::create(['user_id' => $this->user->id, 'name' => 'রহিম']);

        $this->actingAs($this->user)->post(route('loans.store'), [
            'kind' => 'taken', 'contact_id' => $rahim->id, 'principal' => '২০,০০০',
            'start_date' => '2026-10-20', 'account_id' => $this->cash->id,
        ])->assertRedirect(route('loans.index', ['tab' => 'taken']));

        $loan = Loan::withoutGlobalScopes()->firstOrFail();
        $this->assertSame('70000.00', $this->cash->fresh()->balance);
        $this->assertSame(1, Transaction::withoutGlobalScopes()->where('loan_id', $loan->id)->where('type', TransactionType::LoanTaken)->count());

        $this->post(route('loans.pay', $loan), ['amount' => '25000', 'account_id' => $this->cash->id, 'txn_at' => '2026-12-01 10:00'])
            ->assertSessionHasErrors('amount');

        $this->post(route('loans.pay', $loan), ['amount' => '20000', 'account_id' => $this->cash->id, 'txn_at' => '2026-12-01 10:00'])
            ->assertSessionHasNoErrors();

        $this->assertSame('50000.00', $this->cash->fresh()->balance);
        $this->assertNotNull($loan->fresh()->closed_at);
    }

    public function test_bank_loan_balance_follows_the_emi_schedule(): void
    {
        Carbon::setTestNow('2026-12-08 10:00:00');

        $loan = Loan::create([
            'user_id' => $this->user->id, 'book_id' => $this->book->id, 'kind' => LoanKind::Taken,
            'institution' => 'City Bank', 'title' => 'পার্সোনাল লোন', 'principal' => '500000', 'interest_rate' => '9',
            'installment_amount' => '15900', 'installments_total' => 36, 'start_date' => '2026-09-10', 'opening_paid_count' => 3,
        ]);

        $service = app(LoanService::class);
        $this->assertSame('463276.00', $service->forBook($this->book)['owed']);
        $this->assertSame(['count' => 1, 'total' => '15900.00', 'next' => 'City Bank লোন, ১০ ডিসেম্বর'], $service->dueSummary($this->book));

        $service->pay($this->user, $loan, ['amount' => '15900', 'account_id' => $this->cash->id, 'txn_at' => '2026-12-10 10:00']);

        $row = $service->forBook($this->book)['loans'][0];
        $this->assertSame('৪ / ৩৬ কিস্তি দেওয়া', $row['progress']['label']);
        $this->assertSame('পরের কিস্তি · ১০ জানু', $row['cells'][0]['label']);
        $this->assertSame(TransactionType::Emi, Transaction::withoutGlobalScopes()->where('loan_id', $loan->id)->first()->type);
    }

    public function test_user_cannot_see_or_pay_another_users_loan(): void
    {
        $loan = Loan::create([
            'user_id' => $this->user->id, 'book_id' => $this->book->id, 'kind' => LoanKind::Given,
            'title' => 'ধার', 'institution' => 'অফিস', 'principal' => '5000', 'start_date' => '2026-12-01',
        ]);

        $other = User::factory()->create();
        app(UserSetupService::class)->setUp($other);

        $this->actingAs($other)->get(route('loans.edit', $loan))->assertNotFound();
        $this->post(route('loans.pay', $loan), ['amount' => '100', 'account_id' => $this->cash->id, 'txn_at' => '2026-12-01 10:00'])->assertNotFound();
        $this->assertSame(0, Transaction::withoutGlobalScopes()->count());
    }

    public function test_card_bill_and_cash_based_statement(): void
    {
        Carbon::setTestNow('2026-12-08 10:00:00');
        $card = $this->card();
        $txns = app(TransactionService::class);

        Event::fake([CardLimitReached::class]);
        $txns->cashOut($this->user, ['account_id' => $card->id, 'amount' => '32000', 'txn_at' => '2026-11-20 10:00']);
        $txns->cashOut($this->user, ['account_id' => $card->id, 'amount' => '5000', 'txn_at' => '2026-12-02 10:00']);

        $bill = app(CardService::class)->bill($card->fresh());
        $this->assertSame(['নভেম্বরের বিল', '32000.00', '1600.00', '2026-12-10', 2], [
            $bill['label'], $bill['total'], $bill['minimum'], $bill['due_date']->toDateString(), $bill['days_left'],
        ]);

        // Card spending is not cash out; paying the bill is.
        $statement = app(StatementService::class);
        $before = $statement->forPeriod($this->book, Carbon::parse('2026-12-01'), Carbon::parse('2026-12-08 23:59:59'));
        $this->assertSame('0.00', $before['totalOut']);

        $this->actingAs($this->user)->post(route('cards.pay', $card), ['amount' => '10000', 'account_id' => $this->cash->id, 'txn_at' => '2026-12-08 09:00'])
            ->assertRedirect(route('cards.show', $card));

        $after = $statement->forPeriod($this->book, Carbon::parse('2026-12-01'), Carbon::parse('2026-12-08 23:59:59'));
        $this->assertSame('10000.00', $after['totalOut']);
        $this->assertSame('-27000.00', $card->fresh()->balance);
        $this->assertSame('22000.00', app(CardService::class)->bill($card->fresh())['total']);

        $this->get(route('cards.show', $card))->assertOk();
    }

    public function test_card_limit_alert_fires_once_when_crossing_80_percent(): void
    {
        Event::fake([CardLimitReached::class]);
        $card = $this->card('10000');
        $txns = app(TransactionService::class);

        $txns->cashOut($this->user, ['account_id' => $card->id, 'amount' => '7000']);
        Event::assertNotDispatched(CardLimitReached::class);

        $txns->cashOut($this->user, ['account_id' => $card->id, 'amount' => '1500']);
        Event::assertDispatched(CardLimitReached::class, fn (CardLimitReached $e) => $e->percent === 85);

        $txns->cashOut($this->user, ['account_id' => $card->id, 'amount' => '500']);
        Event::assertDispatchedTimes(CardLimitReached::class, 1);
    }

    public function test_reminders_are_sent_once(): void
    {
        Carbon::setTestNow('2026-12-08 09:00:00');
        Loan::create([
            'user_id' => $this->user->id, 'book_id' => $this->book->id, 'kind' => LoanKind::Dps,
            'institution' => 'Islami Bank', 'title' => 'DPS', 'principal' => '300000', 'installment_amount' => '5000',
            'installments_total' => 60, 'start_date' => '2026-12-10',
        ]);

        $reminders = app(ReminderService::class);
        $this->assertSame(1, $reminders->sendAll());
        $this->assertSame(0, $reminders->sendAll());

        $data = $this->user->notifications()->first()->data;
        $this->assertSame('কিস্তি: ২ দিন বাকি', $data['title']);
        $this->assertSame('Islami Bank DPS · ৳ ৫,০০০ · ১০ ডিসে', $data['body']);
    }
}
