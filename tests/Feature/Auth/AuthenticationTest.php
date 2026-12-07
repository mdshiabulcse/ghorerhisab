<?php

namespace Tests\Feature\Auth;

use App\Models\LoginHistory;
use App\Models\User;
use App\Notifications\NewDeviceLoginAlert;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }

    public function test_users_can_authenticate_with_email(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'login' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('home', absolute: false));
    }

    public function test_users_can_authenticate_with_phone_in_bangla_digits(): void
    {
        User::factory()->create(['phone' => '01711000000']);

        $this->post('/login', ['login' => '০১৭১১-০০০০০০', 'password' => 'password']);

        $this->assertAuthenticated();
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'login' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors(['login' => trans('auth.failed')]);
        $this->assertSame('failed', LoginHistory::withoutGlobalScopes()->value('status')->value);
    }

    public function test_login_is_locked_after_five_failed_attempts(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 5) as $i) {
            $this->post('/login', ['login' => $user->email, 'password' => 'wrong-password']);
        }

        $response = $this->post('/login', ['login' => $user->email, 'password' => 'password']);

        $this->assertGuest();
        $response->assertSessionHasErrors('login');
    }

    public function test_login_from_a_new_device_sends_an_alert(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.1'])
            ->withHeader('User-Agent', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/120.0 Safari/537.36')
            ->post('/login', ['login' => $user->email, 'password' => 'password']);
        $this->post('/logout');

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.2'])
            ->withHeader('User-Agent', 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) Version/17.0 Mobile Safari/604.1')
            ->post('/login', ['login' => $user->email, 'password' => 'password']);

        Notification::assertSentToTimes($user, NewDeviceLoginAlert::class, 1);
        $this->assertSame(2, LoginHistory::withoutGlobalScopes()->where('user_id', $user->id)->where('status', 'success')->count());
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }
}
