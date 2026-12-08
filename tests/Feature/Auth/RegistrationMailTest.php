<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Notifications\VerifyEmailBn;
use App\Notifications\WelcomeUser;
use App\Services\UserSetupService;
use Database\Seeders\DefaultDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RegistrationMailTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DefaultDataSeeder::class);
    }

    public function test_registration_sends_welcome_and_verification_mail(): void
    {
        Notification::fake();

        $this->post('/register', [
            'name' => 'মেইল ইউজার',
            'email' => 'mailcheck@example.com',
            'phone' => '01711999111',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'admin',
        ])->assertRedirect(route('home', absolute: false));

        $this->assertTrue(\App\Models\User::where('email', 'mailcheck@example.com')->firstOrFail()->isGeneral());

        $user = User::where('email', 'mailcheck@example.com')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertNull($user->email_verified_at);

        Notification::assertSentTo($user, WelcomeUser::class);
        Notification::assertSentTo($user, VerifyEmailBn::class);
    }
}
