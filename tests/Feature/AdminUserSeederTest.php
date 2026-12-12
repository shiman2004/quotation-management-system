<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class AdminUserSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_an_active_admin_user_from_config(): void
    {
        config([
            'app.admin.name' => 'Initial Admin',
            'app.admin.email' => 'Admin@Example.com',
            'app.admin.password' => 'StrongPass#123',
        ]);

        $this->seed(AdminUserSeeder::class);

        $user = User::where('email', 'admin@example.com')->first();

        $this->assertNotNull($user);
        $this->assertSame('Initial Admin', $user->name);
        $this->assertSame(UserRole::Admin, $user->role);
        $this->assertTrue($user->isAdmin());
        $this->assertTrue($user->is_active);
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue(Hash::check('StrongPass#123', $user->password));
    }

    public function test_seeder_does_not_overwrite_existing_user_password(): void
    {
        $existing = User::factory()->inactive()->create([
            'email' => 'admin@example.com',
            'password' => 'OriginalPass#123',
            'role' => UserRole::Staff,
        ]);

        config([
            'app.admin.name' => 'Ignored Name',
            'app.admin.email' => 'admin@example.com',
            'app.admin.password' => 'DifferentPass#456',
        ]);

        $this->seed(AdminUserSeeder::class);

        $existing->refresh();

        $this->assertSame(UserRole::Admin, $existing->role);
        $this->assertTrue($existing->is_active);
        $this->assertTrue(Hash::check('OriginalPass#123', $existing->password));
    }

    public function test_seeder_throws_when_credentials_are_missing(): void
    {
        config([
            'app.admin.email' => '',
            'app.admin.password' => '',
        ]);

        $this->expectException(RuntimeException::class);

        $this->seed(AdminUserSeeder::class);
    }
}
