<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DefaultDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_sent_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
    }

    public function test_every_screen_renders_for_a_new_user(): void
    {
        $this->seed(DefaultDataSeeder::class);
        $user = User::factory()->create();
        $this->actingAs($user);

        foreach (['home', 'transactions.create', 'statement.index', 'contacts.index', 'contacts.create', 'family.index', 'family.create', 'notifications.index', 'wallets.index', 'wallets.create', 'categories.index', 'purposes.index', 'books.index', 'loans.index', 'loans.create', 'cards.index', 'more', 'apps.index', 'apps.calculator', 'apps.age', 'apps.notes', 'apps.puzzles', 'apps.social', 'apps.share', 'security.logins', 'profile.edit'] as $route) {
            $this->get(route($route))->assertOk();
        }

        $this->get(route('statement.pdf'))->assertRedirect(route('statement.index'));
    }
}
