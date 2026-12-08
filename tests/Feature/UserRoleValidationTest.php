<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\UserSetupService;
use Database\Seeders\DefaultDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class UserRoleValidationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DefaultDataSeeder::class);
        Notification::fake();
    }

    public function test_registration_creates_general_role_user(): void
    {
        $this->post('/register', [
            'name' => 'সাধারণ',
            'email' => 'general@example.com',
            'phone' => '01711000111',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'admin', // ignored / not accepted as admin
        ])->assertRedirect(route('home', absolute: false));

        $user = User::where('email', 'general@example.com')->firstOrFail();
        $this->assertSame(UserRole::General, $user->role);
        $this->assertTrue($user->isGeneral());
        $this->assertFalse($user->isAdmin());
    }

    public function test_duplicate_email_is_rejected(): void
    {
        User::factory()->create(['email' => 'taken@example.com', 'phone' => '01711000222']);

        $this->post('/register', [
            'name' => 'দুই',
            'email' => 'taken@example.com',
            'phone' => '01711000333',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertSessionHasErrors('email');
    }

    public function test_duplicate_phone_is_rejected(): void
    {
        User::factory()->create(['email' => 'one@example.com', 'phone' => '01711000444']);

        $this->post('/register', [
            'name' => 'দুই',
            'email' => 'two@example.com',
            'phone' => '01711000444',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertSessionHasErrors('phone');
    }

    public function test_phone_is_required_on_register(): void
    {
        $this->post('/register', [
            'name' => 'ফোন ছাড়া',
            'email' => 'nophone@example.com',
            'phone' => '',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertSessionHasErrors('phone');
    }

    public function test_admin_role_user_can_be_created_by_factory_not_public_register(): void
    {
        $admin = User::factory()->admin()->create([
            'email' => 'role-admin@example.com',
            'phone' => '01711000555',
        ]);

        $this->assertSame(UserRole::Admin, $admin->role);
        $this->assertDatabaseCount('users', 1);
        $this->assertSame(1, User::query()->where('role', UserRole::Admin)->count());
        $this->assertSame(0, User::query()->where('role', UserRole::General)->count());
    }

    public function test_profile_cannot_reuse_another_users_phone_or_email(): void
    {
        $setup = app(UserSetupService::class);
        $a = User::factory()->create(['email' => 'a@example.com', 'phone' => '01711000666']);
        $b = User::factory()->create(['email' => 'b@example.com', 'phone' => '01711000777']);
        $setup->setUp($a);
        $setup->setUp($b);

        $this->actingAs($a)
            ->patch(route('profile.update'), [
                'name' => $a->name,
                'email' => 'b@example.com',
                'phone' => '01711000666',
            ])
            ->assertSessionHasErrors('email');

        $this->actingAs($a)
            ->patch(route('profile.update'), [
                'name' => $a->name,
                'email' => 'a@example.com',
                'phone' => '01711000777',
            ])
            ->assertSessionHasErrors('phone');
    }
}
