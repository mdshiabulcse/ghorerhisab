<?php

namespace Tests\Feature;

use App\Enums\AccountType;
use App\Enums\Direction;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\Category;
use App\Models\Purpose;
use App\Models\User;
use App\Services\BookService;
use App\Services\UserSetupService;
use Database\Seeders\DefaultDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PersonalSettingsTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private User $other;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DefaultDataSeeder::class);

        $setup = app(UserSetupService::class);
        $this->user = User::factory()->create(['name' => 'করিম', 'email' => 'a@example.com', 'phone' => '01711000010']);
        $this->other = User::factory()->create(['name' => 'অন্য', 'email' => 'b@example.com', 'phone' => '01711000011']);
        $setup->setUp($this->user);
        $setup->setUp($this->other);
    }

    public function test_user_can_add_expense_category_and_see_it_on_entry_form(): void
    {
        $this->actingAs($this->user)
            ->post(route('categories.store'), ['name' => 'গ্যাস বিল'])
            ->assertRedirect();

        $mine = Category::ownedBy($this->user)->where('name', 'গ্যাস বিল')->where('user_id', $this->user->id)->first();
        $this->assertNotNull($mine);
        $this->assertSame(Direction::Out, $mine->direction);
        $this->assertSame(TransactionType::Expense, $mine->txn_type);

        $this->actingAs($this->user)
            ->get(route('transactions.create', ['mode' => 'out']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('expenseCategories')
                ->where('expenseCategories', fn ($cats) => collect($cats)->contains(fn ($c) => $c['label'] === 'গ্যাস বিল')));

        $this->actingAs($this->other)
            ->get(route('transactions.create', ['mode' => 'out']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('expenseCategories', fn ($cats) => ! collect($cats)->contains(fn ($c) => $c['label'] === 'গ্যাস বিল')));
    }

    public function test_user_can_add_purpose_only_for_themselves(): void
    {
        $this->actingAs($this->user)
            ->post(route('purposes.store'), ['name' => 'গ্যাসের টাকা'])
            ->assertRedirect();

        $this->assertDatabaseHas('purposes', ['user_id' => $this->user->id, 'name' => 'গ্যাসের টাকা']);
        $this->assertDatabaseMissing('purposes', ['user_id' => $this->other->id, 'name' => 'গ্যাসের টাকা']);

        $this->actingAs($this->other)
            ->get(route('purposes.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('items', fn ($items) => ! collect($items)->contains(fn ($i) => $i['name'] === 'গ্যাসের টাকা' && ! $i['is_system'])));
    }

    public function test_system_category_cannot_be_updated_or_deleted(): void
    {
        $system = Category::withoutGlobalScopes()
            ->whereNull('user_id')
            ->where('name', 'বাজার')
            ->firstOrFail();

        $this->actingAs($this->user)
            ->put(route('categories.update', $system), ['name' => 'হ্যাক বাজার'])
            ->assertForbidden();

        $this->actingAs($this->user)
            ->delete(route('categories.destroy', $system))
            ->assertForbidden();

        $this->assertDatabaseHas('categories', ['id' => $system->id, 'name' => 'বাজার', 'user_id' => null]);
    }

    public function test_system_purpose_cannot_be_updated_or_deleted(): void
    {
        $system = Purpose::withoutGlobalScopes()
            ->whereNull('user_id')
            ->firstOrFail();

        $original = $system->name;

        $this->actingAs($this->user)
            ->put(route('purposes.update', $system), ['name' => 'হ্যাক কারণ'])
            ->assertForbidden();

        $this->actingAs($this->user)
            ->delete(route('purposes.destroy', $system))
            ->assertForbidden();

        $this->assertDatabaseHas('purposes', ['id' => $system->id, 'name' => $original, 'user_id' => null]);
    }

    public function test_settings_pages_mark_system_items_locked(): void
    {
        $this->actingAs($this->user)
            ->get(route('categories.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('items')
                ->where('items', fn ($items) => collect($items)->contains(fn ($i) => $i['is_system'] === true && $i['can_edit'] === false)
                    && collect($items)->every(fn ($i) => ! $i['is_system'] || $i['can_edit'] === false)));

        $this->actingAs($this->user)
            ->get(route('purposes.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('items', fn ($items) => collect($items)->contains(fn ($i) => $i['is_system'] === true && $i['can_edit'] === false)));
    }

    public function test_user_cannot_edit_another_users_purpose(): void
    {
        $purpose = Purpose::create(['user_id' => $this->user->id, 'name' => 'নিজের কারণ', 'sort_order' => 99]);

        $this->actingAs($this->other)
            ->put(route('purposes.update', $purpose), ['name' => 'হ্যাক'])
            ->assertNotFound();
    }

    public function test_wallets_are_user_wise_and_editable(): void
    {
        $book = app(BookService::class)->current($this->user);

        $this->actingAs($this->user)
            ->post(route('wallets.store'), [
                'name' => 'Nagad Personal',
                'type' => AccountType::Mfs->value,
                'opening_balance' => '100',
            ])
            ->assertRedirect();

        $wallet = Account::ownedBy($this->user)->where('name', 'Nagad Personal')->firstOrFail();
        $this->assertSame((int) $this->user->id, (int) $wallet->user_id);
        $this->assertSame((int) $book->id, (int) $wallet->book_id);

        $this->actingAs($this->user)
            ->put(route('wallets.update', $wallet), [
                'name' => 'Nagad Updated',
                'type' => AccountType::Mfs->value,
                'is_active' => true,
            ])
            ->assertRedirect(route('wallets.index'));

        $this->assertDatabaseHas('accounts', ['id' => $wallet->id, 'name' => 'Nagad Updated', 'user_id' => $this->user->id]);

        $this->actingAs($this->other)
            ->get(route('wallets.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('wallets', fn ($rows) => ! collect($rows)->contains(fn ($w) => $w['name'] === 'Nagad Updated')));

        $this->actingAs($this->other)
            ->put(route('wallets.update', $wallet), [
                'name' => 'Hacked',
                'type' => AccountType::Mfs->value,
                'is_active' => true,
            ])
            ->assertNotFound();
    }
}
