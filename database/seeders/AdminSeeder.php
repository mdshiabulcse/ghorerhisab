<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Admin;
use App\Models\User;
use App\Services\UserSetupService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('SUPER_ADMIN_EMAIL', 'admin@ghorerhisab.local');
        $password = env('SUPER_ADMIN_PASSWORD', 'password');
        $name = env('SUPER_ADMIN_NAME', 'Super Admin');
        $phone = env('SUPER_ADMIN_PHONE', '01711000999');

        Admin::query()->updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => $password,
                'is_active' => true,
            ],
        );

        // Same email/phone cannot become a second general user — admin role lives on users too.
        $user = User::query()->updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'phone' => $phone,
                'password' => Hash::make($password),
                'role' => UserRole::Admin,
                'email_verified_at' => now(),
            ],
        );

        if ($user->role !== UserRole::Admin) {
            $user->forceFill(['role' => UserRole::Admin])->save();
        }

        if ($user->phone !== $phone && ! User::query()->where('phone', $phone)->where('id', '!=', $user->id)->exists()) {
            $user->forceFill(['phone' => $phone])->save();
        }

        app(UserSetupService::class)->setUp($user);

        $this->command?->info("Manage admin: {$email} (admins table)");
        $this->command?->info("User admin role: {$email} / phone {$phone}");
    }
}
