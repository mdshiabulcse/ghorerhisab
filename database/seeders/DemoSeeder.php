<?php

namespace Database\Seeders;

use App\Enums\AccountType;
use App\Enums\ConnectionStatus;
use App\Enums\ConversationRole;
use App\Enums\ConversationType;
use App\Enums\LoanKind;
use App\Enums\LoginStatus;
use App\Enums\MessageType;
use App\Enums\SharedTransferStatus;
use App\Enums\TransactionType;
use App\Events\CardLimitReached;
use App\Events\LargeTransactionCreated;
use App\Events\TransferCompleted;
use App\Models\Account;
use App\Models\Book;
use App\Models\Category;
use App\Models\Connection;
use App\Models\Contact;
use App\Models\Conversation;
use App\Models\Loan;
use App\Models\LoginHistory;
use App\Models\Message;
use App\Models\Purpose;
use App\Models\RelationType;
use App\Models\SharedTransfer;
use App\Models\User;
use App\Notifications\NewDeviceLoginAlert;
use App\Notifications\TransactionAlert;
use App\Services\TransactionService;
use App\Services\TransferService;
use App\Services\UserSetupService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;

/**
 * Demo account "করিম সাহেব" with the wallets, people and December 2026 numbers shown in the design PNGs.
 *
 * Logins (password "password" for all):
 * - করিম সাহেব: karim@example.com / 01711000000
 * - Md Nurul Islam (বাবা): nurul@example.com / 01711000001
 * - K M Mobassira (স্ত্রী): mobassira@example.com / 01711000002
 */
class DemoSeeder extends Seeder
{
    public function run(TransactionService $transactions, TransferService $transfers, UserSetupService $setup): void
    {
        if (User::where('email', 'karim@example.com')->exists()) {
            $this->command?->warn('Demo user already exists — skipped full seed.');
            $this->ensureFamilyUsers($setup);
            $this->seedFamilyLinks();

            return;
        }

        $user = User::create([
            'name' => 'করিম সাহেব',
            'email' => 'karim@example.com',
            'phone' => '01711000000',
            'password' => 'password',
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();

        $book = Book::create(['user_id' => $user->id, 'name' => UserSetupService::DEFAULT_BOOK, 'opening_balance' => '55000']);
        Book::create(['user_id' => $user->id, 'name' => 'ব্যবসার খাতা']);
        $user->forceFill(['current_book_id' => $book->id])->save();

        $wallet = fn (string $name, AccountType $type, string $opening, int $sort) => Account::create([
            'user_id' => $user->id, 'book_id' => $book->id, 'name' => $name, 'type' => $type,
            'opening_balance' => $opening, 'balance' => $opening, 'sort_order' => $sort,
        ]);
        $cash = $wallet('ক্যাশ', AccountType::Cash, '10000', 1);
        $bkash = $wallet('bKash', AccountType::Mfs, '5000', 2);
        $city = $wallet('City Bank', AccountType::Bank, '40000', 3);

        // 07-credit-card.png: limit 2,00,000; November bill 32,000; 45,600 used now.
        $card = fn (string $name, string $issuer, string $last4, string $limit, int $statementDay, int $dueDay, int $sort) => Account::create([
            'user_id' => $user->id, 'book_id' => $book->id, 'name' => $name, 'type' => AccountType::CreditCard,
            'opening_balance' => '0', 'balance' => '0', 'credit_limit' => $limit, 'card_issuer' => $issuer,
            'card_last4' => $last4, 'statement_day' => $statementDay, 'due_day' => $dueDay, 'sort_order' => $sort,
        ]);
        $amex = $card('Amex Platinum', 'City Bank', '4521', '200000', 25, 10, 4);
        $card('Visa Classic', 'EBL', '7788', '50000', 15, 5, 5);

        $setup->setUp($user);

        $relation = fn (string $name) => RelationType::withoutGlobalScopes()->whereNull('user_id')->where('name', $name)->value('id');
        $person = fn (string $name, string $rel, ?string $phone = null) => Contact::create([
            'user_id' => $user->id, 'name' => $name, 'relation_type_id' => $relation($rel), 'phone' => $phone,
        ]);
        // Local nicknames only — never copy/overwrite the other user's account name.
        $abba = $person('আব্বা', 'বাবা', '01711000001');
        $wife = $person('স্ত্রী', 'স্ত্রী', '01711000002');
        $sister = $person('বোন (সুমি)', 'বোন', '01711000003');
        $rahim = $person('রহিম', 'বন্ধু', '01711000004');

        $this->ensureFamilyUsers($setup);

        $category = fn (string $name) => Category::withoutGlobalScopes()->whereNull('user_id')->where('name', $name)->value('id');
        $purpose = fn (string $name) => Purpose::withoutGlobalScopes()->where(fn ($q) => $q->whereNull('user_id')->orWhere('user_id', $user->id))->where('name', $name)->value('id');
        $collegeFee = Purpose::create(['user_id' => $user->id, 'name' => 'কলেজ ফি', 'sort_order' => 10]);

        $in = fn (string $at, Account $acc, string $amount, string $cat, ?string $note = null, ?Contact $c = null, TransactionType $type = TransactionType::Income) => $transactions->cashIn($user, [
            'type' => $type->value, 'account_id' => $acc->id, 'amount' => $amount, 'txn_at' => $at,
            'category_id' => $category($cat), 'note' => $note, 'contact_id' => $c?->id,
        ]);
        $expense = fn (string $at, Account $acc, string $amount, string $cat, ?string $note = null) => $transactions->cashOut($user, [
            'type' => TransactionType::Expense->value, 'account_id' => $acc->id, 'amount' => $amount, 'txn_at' => $at,
            'category_id' => $category($cat), 'note' => $note,
        ]);
        $give = fn (string $at, Account $acc, string $amount, Contact $c, ?int $purposeId, ?string $note = null) => $transfers->toContact($user, [
            'account_id' => $acc->id, 'amount' => $amount, 'txn_at' => $at, 'contact_id' => $c->id,
            'category_id' => $category('পরিবারকে'), 'purpose_id' => $purposeId, 'note' => $note,
        ]);
        $move = fn (string $at, Account $from, Account $to, string $amount) => $transfers->toAccount($user, [
            'account_id' => $from->id, 'to_account_id' => $to->id, 'amount' => $amount, 'txn_at' => $at,
        ]);

        Event::fakeFor(function () use ($in, $expense, $give, $move, $transactions, $user, $cash, $bkash, $city, $amex, $abba, $wife, $sister, $rahim, $purpose, $collegeFee, $category) {
            // October 2026
            $in('2026-10-01 10:00', $city, '50000', 'বেতন', 'মাসিক বেতন');
            $give('2026-10-03 19:30', $city, '30000', $wife, $purpose('সংসার খরচ'));
            $give('2026-10-05 11:00', $city, '10000', $abba, $purpose('মাসিক খরচ'));
            $give('2026-10-10 20:15', $bkash, '4000', $abba, $purpose('ওষুধ'));
            $transactions->cashOut($user, [
                'type' => TransactionType::LoanGiven->value, 'account_id' => $city->id, 'amount' => '15000',
                'txn_at' => '2026-10-15 17:00', 'contact_id' => $sister->id, 'category_id' => $category('ধার দিলাম'),
            ]);
            $in('2026-10-20 13:00', $cash, '20000', 'ধার নেওয়া', null, $rahim, TransactionType::LoanTaken);
            $expense('2026-10-25 18:40', $cash, '12000', 'বাজার');

            // November 2026
            $in('2026-11-01 10:00', $city, '50000', 'বেতন', 'মাসিক বেতন');
            $give('2026-11-03 19:30', $city, '30000', $wife, $purpose('সংসার খরচ'));
            $move('2026-11-07 12:00', $city, $bkash, '10000');
            $give('2026-11-08 21:00', $bkash, '4000', $abba, $purpose('ওষুধ'));
            $give('2026-11-12 16:30', $cash, '2000', $abba, null);
            $expense('2026-11-15 18:10', $cash, '7800', 'বাজার');
            $give('2026-11-20 15:45', $city, '28000', $wife, $purpose('শপিং'));
            $expense('2026-11-25 11:20', $bkash, '6700', 'বিল', 'ইন্টারনেট ও মোবাইল বিল');
            $expense('2026-11-28 10:00', $city, '15500', 'বিল', 'বাড়ি ভাড়া');

            // December 2026 — the rows on the statement screen
            $in('2026-12-01 10:00', $city, '50000', 'বেতন', 'মাসিক বেতন');
            $move('2026-12-01 12:00', $city, $bkash, '20000');
            $give('2026-12-02 20:30', $bkash, '2000', $abba, $purpose('ওষুধ'), 'ডায়াবেটিসের ওষুধ');
            $give('2026-12-03 19:00', $cash, '8000', $wife, $purpose('সংসার খরচ'));
            $in('2026-12-05 14:00', $cash, '10000', 'ব্যবসা', 'ব্যবসার বিক্রি');
            $expense('2026-12-05 18:30', $cash, '5000', 'বাজার');
            $give('2026-12-06 11:15', $bkash, '4800', $sister, $collegeFee->id);
            $expense('2026-12-07 10:30', $bkash, '3000', 'বিল', 'বিদ্যুৎ বিল');
            $give('2026-12-07 21:10', $bkash, '2000', $abba, $purpose('ওষুধ'), 'ডায়াবেটিসের ওষুধ');

            // Credit card. Card spending stays out of the cash statement until the bill is paid.
            $expense('2026-11-05 19:00', $amex, '8000', 'বাজার', 'সুপারশপ');
            $expense('2026-11-10 21:00', $amex, '4500', 'রেস্টুরেন্ট', 'রেস্টুরেন্ট');
            $expense('2026-11-18 16:00', $amex, '14500', 'বাজার', 'অনলাইন শপিং');
            $expense('2026-11-22 12:00', $amex, '5000', 'মোবাইল', 'মোবাইল কেনা · EMI ২/১২');
            $in('2026-11-28 11:00', $amex, '7000', 'অন্যান্য', 'রিফান্ড · অনলাইন শপিং');
            $expense('2026-12-02 20:45', $amex, '3100', 'রেস্টুরেন্ট', 'রেস্টুরেন্ট');
            $expense('2026-12-05 12:00', $amex, '5000', 'মোবাইল', 'মোবাইল কেনা · EMI ৩/১২');
            $expense('2026-12-06 15:30', $amex, '12500', 'বাজার', 'অনলাইন শপিং');
        }, [TransferCompleted::class, LargeTransactionCreated::class, CardLimitReached::class]);

        $this->seedLoans($user, $book, $sister, $rahim);
        $this->seedNotifications($user, $amex);
        $this->seedLogins($user);
        $this->seedFamilyLinks();
    }

    /**
     * 06-loans-dps.png and the home "এই মাসে ৩টি কিস্তি · ৳ ২৩,৯০০" box.
     * Installments paid before December are opening counts, so the wallet balances stay as in the PNGs.
     */
    private function seedLoans(User $user, Book $book, Contact $sister, Contact $rahim): void
    {
        $loan = fn (array $data) => Loan::create(['user_id' => $user->id, 'book_id' => $book->id, ...$data]);

        $loan([
            'kind' => LoanKind::Taken, 'institution' => 'City Bank', 'title' => 'পার্সোনাল লোন',
            'principal' => '500000', 'interest_rate' => '9', 'installment_amount' => '15900', 'installments_total' => 36,
            'start_date' => '2026-09-10', 'opening_paid_count' => 3, 'opening_paid_amount' => '47700',
        ]);
        $fromRahim = $loan([
            'kind' => LoanKind::Taken, 'title' => 'হাতে ধার', 'contact_id' => $rahim->id,
            'principal' => '20000', 'start_date' => '2026-10-20', 'due_date' => '2027-03-31',
        ]);
        $toSister = $loan([
            'kind' => LoanKind::Given, 'title' => 'হাতে ধার', 'contact_id' => $sister->id,
            'principal' => '15000', 'start_date' => '2026-10-15', 'due_date' => '2027-06-30',
        ]);
        $loan([
            'kind' => LoanKind::Dps, 'institution' => 'Islami Bank', 'title' => 'DPS',
            'principal' => '300000', 'interest_rate' => '7', 'installment_amount' => '5000', 'installments_total' => 60,
            'start_date' => '2024-12-15', 'opening_paid_count' => 24, 'opening_paid_amount' => '120000',
        ]);
        $loan([
            'kind' => LoanKind::Dps, 'institution' => 'Prime Bank', 'title' => 'মাসিক সঞ্চয়',
            'principal' => '108000', 'installment_amount' => '3000', 'installments_total' => 36,
            'start_date' => '2026-04-20', 'opening_paid_count' => 8, 'opening_paid_amount' => '24000',
        ]);

        // The money that changed hands in October belongs to these two loans.
        DB::table('transactions')->where('user_id', $user->id)->where('type', TransactionType::LoanTaken->value)
            ->where('contact_id', $rahim->id)->update(['loan_id' => $fromRahim->id]);
        DB::table('transactions')->where('user_id', $user->id)->where('type', TransactionType::LoanGiven->value)
            ->where('contact_id', $sister->id)->update(['loan_id' => $toSister->id]);
    }

    /** The four notifications on 08-notifications.png. */
    private function seedNotifications(User $user, Account $card): void
    {
        $txnId = fn (string $at) => DB::table('transactions')->where('user_id', $user->id)->where('txn_at', $at)->value('id');

        $rows = [
            [TransactionAlert::class, ['kind' => 'transfer', 'title' => 'ট্রান্সফার সম্পন্ন: ৳ ২,০০০', 'body' => 'আব্বাকে · ওষুধ · bKash ব্যালেন্স ৳ ৮,৫০০', 'transaction_id' => $txnId('2026-12-07 21:10:00'), 'emailed' => true], '2026-12-07 21:10:00', null],
            [TransactionAlert::class, ['kind' => 'due', 'title' => 'কার্ডের বিল: ৩ দিন বাকি', 'body' => 'City Bank •••• 4521 · ৳ ৩২,০০০ · ১০ ডিসে', 'transaction_id' => null, 'url' => route('cards.show', $card->id), 'key' => "card:{$card->id}:2026-12-10", 'emailed' => false], '2026-12-07 09:00:00', null],
            [NewDeviceLoginAlert::class, ['kind' => 'security', 'title' => 'নতুন ডিভাইস থেকে লগইন', 'body' => 'Chrome · Windows · ঢাকা। আপনি না হলে পাসওয়ার্ড বদলান।', 'transaction_id' => null, 'emailed' => true], '2026-12-06 16:22:00', null],
            [TransactionAlert::class, ['kind' => 'in', 'title' => 'Cash In: ৳ ১০,০০০', 'body' => 'ব্যবসার বিক্রি · ক্যাশ ওয়ালেট', 'transaction_id' => $txnId('2026-12-05 14:00:00'), 'emailed' => false], '2026-12-05 14:00:00', '2026-12-05 15:00:00'],
        ];

        foreach ($rows as [$type, $data, $at, $readAt]) {
            DB::table('notifications')->insert([
                'id' => (string) Str::uuid(),
                'type' => $type,
                'notifiable_type' => User::class,
                'notifiable_id' => $user->id,
                'data' => json_encode($data, JSON_UNESCAPED_UNICODE),
                'read_at' => $readAt,
                'created_at' => $at,
                'updated_at' => $at,
            ]);
        }
    }

    private function seedLogins(User $user): void
    {
        $rows = [
            ['Chrome', 'AndroidOS', 'mobile', '103.120.10.5', '2026-12-01 08:30:00'],
            ['Chrome', 'Windows', 'desktop', '103.120.10.9', '2026-12-06 16:22:00'],
        ];

        foreach ($rows as [$browser, $os, $device, $ip, $at]) {
            LoginHistory::create([
                'user_id' => $user->id, 'ip' => $ip, 'browser' => $browser, 'os' => $os,
                'device_type' => $device, 'status' => LoginStatus::Success, 'login_at' => $at,
            ]);
        }
    }

    /**
     * Create family app accounts if missing. Never overwrites an existing user's name.
     * Local contact nicknames (আব্বা / স্ত্রী) stay on করিম's side only.
     */
    private function ensureFamilyUsers(UserSetupService $setup): void
    {
        foreach ($this->familyMembers() as $row) {
            $member = User::firstOrCreate(
                ['email' => $row['email']],
                [
                    'name' => $row['name'],
                    'phone' => $row['phone'],
                    'password' => 'password',
                ],
            );

            if (! $member->phone) {
                $member->forceFill(['phone' => $row['phone']])->save();
            }

            if (! $member->email_verified_at) {
                $member->forceFill(['email_verified_at' => now()])->save();
            }

            $setup->setUp($member);
            $this->command?->info("Family user ready: {$member->name} ({$member->phone})");
        }

        $karim = User::where('email', 'karim@example.com')->first();
        if (! $karim) {
            return;
        }

        $relationId = fn (string $name) => RelationType::withoutGlobalScopes()
            ->whereNull('user_id')->where('name', $name)->value('id');

        foreach ($this->familyMembers() as $row) {
            $contact = Contact::withoutGlobalScopes()
                ->where('user_id', $karim->id)
                ->where(function ($q) use ($row, $relationId) {
                    $q->where('phone', $row['phone'])
                        ->orWhere('relation_type_id', $relationId($row['their_relation']));
                })
                ->orderBy('id')
                ->first();

            if ($contact) {
                // Keep করিম's nickname; only fill phone / relation if empty.
                $contact->fill([
                    'phone' => $contact->phone ?: $row['phone'],
                    'relation_type_id' => $contact->relation_type_id ?: $relationId($row['their_relation']),
                ])->save();
            } else {
                Contact::create([
                    'user_id' => $karim->id,
                    'name' => $row['my_nickname'],
                    'phone' => $row['phone'],
                    'relation_type_id' => $relationId($row['their_relation']),
                ]);
            }
        }
    }

    /**
     * Accepted connections, linked contacts (both sides), direct chats, sample messages,
     * and one pending shared transfer from করিম → আব্বা.
     */
    private function seedFamilyLinks(): void
    {
        $karim = User::where('email', 'karim@example.com')->first();
        if (! $karim) {
            return;
        }

        $relationId = fn (string $name) => RelationType::withoutGlobalScopes()
            ->whereNull('user_id')->where('name', $name)->value('id');

        foreach ($this->familyMembers() as $row) {
            $other = User::where('email', $row['email'])->first();
            if (! $other) {
                continue;
            }

            [$low, $high] = Connection::pairIds($karim->id, $other->id);

            $connection = Connection::query()->firstOrCreate(
                ['user_low_id' => $low, 'user_high_id' => $high],
                [
                    'requester_id' => $karim->id,
                    'addressee_id' => $other->id,
                    'requester_relation_id' => $relationId($row['their_relation']),
                    'addressee_relation_id' => $relationId($row['my_relation_for_them']),
                    'status' => ConnectionStatus::Accepted,
                    'responded_at' => now()->subDays(3),
                    'note' => null,
                ],
            );

            if ($connection->status !== ConnectionStatus::Accepted) {
                $connection->update([
                    'status' => ConnectionStatus::Accepted,
                    'addressee_relation_id' => $connection->addressee_relation_id ?: $relationId($row['my_relation_for_them']),
                    'responded_at' => $connection->responded_at ?? now()->subDays(3),
                    'blocked_by' => null,
                ]);
            }

            // করিম's contact → linked user. Nickname stays করিম's; User.name is untouched.
            $mine = Contact::withoutGlobalScopes()
                ->where('user_id', $karim->id)
                ->where(fn ($q) => $q->where('phone', $row['phone'])->orWhere('linked_user_id', $other->id))
                ->orderBy('id')
                ->first()
                ?? Contact::create([
                    'user_id' => $karim->id,
                    'name' => $row['my_nickname'],
                    'phone' => $row['phone'],
                    'relation_type_id' => $relationId($row['their_relation']),
                ]);

            // Restore demo nicknames if an older seed stuffed the other user's legal name into the contact.
            if (in_array($mine->name, ['আব্বা (Md Nurul Islam)', 'স্ত্রী (K M Mobassira)'], true)) {
                $mine->name = $row['my_nickname'];
            }

            $mine->fill([
                'linked_user_id' => $other->id,
                'connection_id' => $connection->id,
                'relation_type_id' => $mine->relation_type_id ?: $relationId($row['their_relation']),
                'phone' => $mine->phone ?: $row['phone'],
            ])->save();

            // Other person's contact for করিম — their own nickname, not editing করিম's User.name.
            $theirs = Contact::withoutGlobalScopes()
                ->where('user_id', $other->id)
                ->where('linked_user_id', $karim->id)
                ->first()
                ?? Contact::withoutGlobalScopes()
                    ->where('user_id', $other->id)
                    ->where('phone', $karim->phone)
                    ->first()
                ?? Contact::create([
                    'user_id' => $other->id,
                    'name' => $row['their_nickname_for_me'],
                    'phone' => $karim->phone,
                    'relation_type_id' => $relationId($row['my_relation_for_them']),
                ]);

            $theirs->fill([
                'linked_user_id' => $karim->id,
                'connection_id' => $connection->id,
                'relation_type_id' => $theirs->relation_type_id ?: $relationId($row['my_relation_for_them']),
                'phone' => $theirs->phone ?: $karim->phone,
            ])->save();

            $conversation = Conversation::query()
                ->where('type', ConversationType::Direct)
                ->whereHas('users', fn ($q) => $q->where('users.id', $karim->id))
                ->whereHas('users', fn ($q) => $q->where('users.id', $other->id))
                ->first();

            if (! $conversation) {
                $conversation = Conversation::create([
                    'type' => ConversationType::Direct,
                    'name' => null,
                    'created_by' => $karim->id,
                ]);
                $conversation->users()->attach([
                    $karim->id => ['role' => ConversationRole::Member->value],
                    $other->id => ['role' => ConversationRole::Member->value],
                ]);
            }

            if (! Message::query()->where('conversation_id', $conversation->id)->exists()) {
                Message::create([
                    'conversation_id' => $conversation->id,
                    'user_id' => $karim->id,
                    'type' => MessageType::Text,
                    'body' => 'আসসালামু আলাইকুম, কেমন আছেন?',
                    'created_at' => now()->subDay()->setTime(20, 5),
                    'updated_at' => now()->subDay()->setTime(20, 5),
                ]);
                Message::create([
                    'conversation_id' => $conversation->id,
                    'user_id' => $other->id,
                    'type' => MessageType::Text,
                    'body' => 'ওয়ালাইকুম আসসালাম, আলহামদুলিল্লাহ ভালো।',
                    'created_at' => now()->subDay()->setTime(20, 12),
                    'updated_at' => now()->subDay()->setTime(20, 12),
                ]);
            }
        }

        $this->seedPendingSharedTransfer($karim);
    }

    private function seedPendingSharedTransfer(User $karim): void
    {
        $father = User::where('email', 'nurul@example.com')->first();
        if (! $father) {
            return;
        }

        $txnId = DB::table('transactions')
            ->where('user_id', $karim->id)
            ->where('type', TransactionType::Transfer->value)
            ->whereNotNull('contact_id')
            ->where('contact_id', Contact::withoutGlobalScopes()->where('user_id', $karim->id)->where('linked_user_id', $father->id)->value('id'))
            ->orderByDesc('txn_at')
            ->value('id');

        if (! $txnId || SharedTransfer::query()->where('transaction_id', $txnId)->exists()) {
            return;
        }

        $shared = SharedTransfer::create([
            'transaction_id' => $txnId,
            'sender_id' => $karim->id,
            'receiver_id' => $father->id,
            'status' => SharedTransferStatus::Pending,
        ]);

        $conversation = Conversation::query()
            ->where('type', ConversationType::Direct)
            ->whereHas('users', fn ($q) => $q->where('users.id', $karim->id))
            ->whereHas('users', fn ($q) => $q->where('users.id', $father->id))
            ->first();

        if ($conversation && ! Message::query()->where('conversation_id', $conversation->id)->where('type', MessageType::Transfer)->exists()) {
            Message::create([
                'conversation_id' => $conversation->id,
                'user_id' => $karim->id,
                'type' => MessageType::Transfer,
                'body' => 'ওষুধের টাকা',
                'transaction_id' => $txnId,
                'created_at' => now()->subHours(2),
                'updated_at' => now()->subHours(2),
            ]);
        }

        $this->command?->info("Pending shared transfer #{$shared->id} → Md Nurul Islam");
    }

    /** @return list<array<string, string>> */
    private function familyMembers(): array
    {
        return [
            [
                'name' => 'Md Nurul Islam',
                'email' => 'nurul@example.com',
                'phone' => '01711000001',
                'my_nickname' => 'আব্বা',
                'their_relation' => 'বাবা',
                'my_relation_for_them' => 'সন্তান',
                'their_nickname_for_me' => 'করিম',
            ],
            [
                'name' => 'K M Mobassira',
                'email' => 'mobassira@example.com',
                'phone' => '01711000002',
                'my_nickname' => 'স্ত্রী',
                'their_relation' => 'স্ত্রী',
                'my_relation_for_them' => 'অন্যান্য',
                'their_nickname_for_me' => 'করিম',
            ],
        ];
    }
}

