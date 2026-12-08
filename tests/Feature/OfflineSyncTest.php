<?php

namespace Tests\Feature;

use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\Transaction;
use App\Models\User;
use App\Services\UserSetupService;
use Database\Seeders\DefaultDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class OfflineSyncTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Account $wallet;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DefaultDataSeeder::class);
        $this->user = User::factory()->create([
            'email' => 'offline@example.com',
            'phone' => '01711001122',
        ]);
        app(UserSetupService::class)->setUp($this->user);
        $this->wallet = Account::ownedBy($this->user)->firstOrFail();
    }

    public function test_snapshot_requires_auth_and_returns_payload(): void
    {
        $this->getJson(route('offline.snapshot'))->assertStatus(401);

        $this->actingAs($this->user)
            ->getJson(route('offline.snapshot'))
            ->assertOk()
            ->assertJsonStructure([
                'saved_at',
                'user' => ['id', 'name'],
                'book' => ['id', 'name'],
                'totalBalance',
                'monthIn',
                'monthOut',
                'wallets',
                'entry' => ['wallets', 'expenseCategories', 'purposes'],
            ]);
    }

    public function test_sync_creates_transaction_and_is_idempotent(): void
    {
        $uuid = (string) Str::uuid();

        $payload = [
            'entries' => [[
                'client_uuid' => $uuid,
                'type' => TransactionType::Income->value,
                'amount' => '150.00',
                'account_id' => $this->wallet->id,
                'to_account_id' => null,
                'contact_id' => null,
                'category_id' => null,
                'purpose_id' => null,
                'txn_at' => now()->format('Y-m-d H:i:s'),
                'note' => 'অফলাইন আয়',
            ]],
        ];

        $this->actingAs($this->user)
            ->postJson(route('offline.sync'), $payload)
            ->assertOk()
            ->assertJsonPath('synced.0.client_uuid', $uuid);

        $this->assertSame(1, Transaction::ownedBy($this->user)->where('client_uuid', $uuid)->count());

        $this->actingAs($this->user)
            ->postJson(route('offline.sync'), $payload)
            ->assertOk();

        $this->assertSame(1, Transaction::ownedBy($this->user)->where('client_uuid', $uuid)->count());
        $this->assertDatabaseHas('transactions', [
            'user_id' => $this->user->id,
            'client_uuid' => $uuid,
            'note' => 'অফলাইন আয়',
        ]);
    }
}
