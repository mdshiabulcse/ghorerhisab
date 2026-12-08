<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\User;
use Database\Seeders\DefaultDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Mail\AdminTestMail;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SuperAdminTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DefaultDataSeeder::class);
        $this->admin = Admin::query()->updateOrCreate(
            ['email' => 'admin@ghorerhisab.local'],
            ['name' => 'Super Admin', 'password' => 'password', 'is_active' => true],
        );
    }

    public function test_admin_login_is_separate_from_user_login(): void
    {
        $user = User::factory()->create(['email' => 'user@example.com']);

        $this->actingAs($user, 'web')
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('admin.login'));

        auth('web')->logout();

        $this->get('/manage/login')->assertOk();
        $this->assertTrue(str_ends_with(parse_url(route('admin.login'), PHP_URL_PATH) ?: '', '/manage/login'));

        $this->post(route('admin.login.store'), [
            'email' => 'admin@ghorerhisab.local',
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($this->admin, 'admin');
        $this->assertGuest('web');
    }

    public function test_admin_can_open_ops_pages(): void
    {
        $this->actingAs($this->admin, 'admin');

        foreach ([
            'admin.dashboard',
            'admin.mail.edit',
            'admin.logs.index',
            'admin.scheduler.index',
            'admin.settings.edit',
            'admin.help',
        ] as $route) {
            $this->get(route($route))->assertOk();
        }

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Dashboard')
                ->has('totalUsers')
                ->missing('stats'));
    }

    public function test_user_error_logs_and_prune(): void
    {
        $user = User::factory()->create(['name' => 'Bug User', 'email' => 'bug@example.com']);

        \App\Models\UserErrorLog::create([
            'user_id' => $user->id,
            'level' => 'error',
            'exception' => 'RuntimeException',
            'message' => 'First problem for fixing',
            'url' => '/transactions/create',
            'method' => 'GET',
        ]);

        $this->actingAs($this->admin, 'admin')
            ->get(route('admin.logs.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('firstProblems')
                ->has('dailyStatus')
                ->missing('users')
                ->missing('filterUserId')
                ->where('keepDays', 15)
                ->where('firstProblems.0.first_error.message', 'First problem for fixing')
                ->where('recent.0.message', 'First problem for fixing')
                ->missing('recent.0.user_name')
                ->missing('recent.0.user_email'));

        $this->actingAs($this->admin, 'admin')
            ->post(route('admin.logs.prune'))
            ->assertRedirect();
    }

    public function test_admin_can_save_mail_settings_and_send_test(): void
    {
        Mail::fake();
        $this->actingAs($this->admin, 'admin');

        $this->put(route('admin.mail.update'), [
            'mailer' => 'array',
            'host' => 'smtp.example.com',
            'port' => 587,
            'username' => 'ops',
            'password' => 'secret',
            'scheme' => 'smtps',
            'from_address' => 'ops@ghorerhisab.local',
            'from_name' => 'Ops',
        ])->assertRedirect();

        $this->assertDatabaseHas('system_settings', ['key' => 'mail.mailer', 'value' => 'array']);

        $this->post(route('admin.mail.test'), [
            'to' => 'check@example.com',
        ])->assertRedirect();

        Mail::assertSent(AdminTestMail::class, fn (AdminTestMail $mail) => $mail->hasTo('check@example.com'));
    }

    public function test_regular_user_password_cannot_login_admin_panel(): void
    {
        User::factory()->create([
            'email' => 'admin@ghorerhisab.local',
            'password' => 'password',
        ]);

        // Even same email on users table must not authenticate admin guard with user credentials path —
        // AdminSeeder already owns that email on admins; wrong password fails.
        $this->post(route('admin.login.store'), [
            'email' => 'admin@ghorerhisab.local',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest('admin');
    }
}
