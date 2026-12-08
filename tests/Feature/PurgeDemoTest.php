<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Admin;
use App\Models\Transaction;
use App\Models\User;
use App\Services\DemoPurgeService;
use App\Services\UserSetupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurgeDemoTest extends TestCase
{
    use RefreshDatabase;

    public function test_purge_keeps_super_admin_and_removes_demo_users_and_transactions(): void
    {
        $this->seed(\Database\Seeders\AdminSeeder::class);

        $demo = User::factory()->create([
            'email' => 'karim@example.com',
            'phone' => '01711000000',
            'role' => UserRole::General,
        ]);
        app(UserSetupService::class)->setUp($demo);

        $book = $demo->books()->first();
        $wallet = $demo->accounts()->first();
        Transaction::query()->create([
            'user_id' => $demo->id,
            'book_id' => $book->id,
            'ref_no' => 'T-TEST-1',
            'direction' => 'in',
            'type' => 'income',
            'account_id' => $wallet->id,
            'amount' => '100.00',
            'txn_at' => now(),
        ]);

        $this->assertSame(1, Transaction::query()->count());
        $this->assertTrue(User::query()->where('email', 'karim@example.com')->exists());

        $result = app(DemoPurgeService::class)->purgeDemoUsers();

        $this->assertSame(1, $result['deleted_users']);
        $this->assertSame(1, $result['kept_users']);
        $this->assertGreaterThanOrEqual(1, $result['kept_admins']);
        $this->assertFalse(User::query()->where('email', 'karim@example.com')->exists());
        $this->assertSame(0, Transaction::query()->count());
        $this->assertTrue(User::query()->where('role', UserRole::Admin)->exists());
        $this->assertTrue(Admin::query()->where('email', env('SUPER_ADMIN_EMAIL', 'admin@ghorerhisab.local'))->exists());
    }
}
