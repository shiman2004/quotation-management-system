<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class AdminUserSeeder extends Seeder
{
    /**
     * Create the initial administrator from the ADMIN_* environment values.
     *
     * Safe to run more than once: an existing account is promoted to an
     * active admin, but its password is never overwritten.
     */
    public function run(): void
    {
        $name = config('app.admin.name') ?: 'Administrator';
        $email = config('app.admin.email');
        $password = config('app.admin.password');

        if (blank($email) || blank($password)) {
            throw new RuntimeException('Set ADMIN_EMAIL and ADMIN_PASSWORD in .env before seeding the admin user.');
        }

        $user = User::firstOrNew(['email' => strtolower($email)]);

        if (! $user->exists) {
            $user->name = $name;
            $user->password = $password; // hashed by the model cast
            $user->email_verified_at = now();
        }

        $user->role = UserRole::Admin;
        $user->is_active = true;
        $user->save();

        $this->command?->info("Admin user ready: {$user->email}");
    }
}
