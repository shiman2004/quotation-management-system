<?php

namespace Tests\Feature\Users;

use App\Enums\UserRole;
use App\Livewire\Users\Index;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('users.index'))
            ->assertRedirect(route('login'));
    }

    public function test_staff_cannot_access_user_management(): void
    {
        $staff = User::factory()->create();

        $this->actingAs($staff)
            ->get(route('users.index'))
            ->assertForbidden();

        $this->actingAs($staff)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee(route('users.index'), false);

        Livewire::actingAs($staff)
            ->test(Index::class)
            ->assertForbidden();
    }

    public function test_admin_can_create_staff_user_who_can_sign_in_with_full_module_access(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        $this->get(route('users.index'))
            ->assertOk()
            ->assertSee('Add Staff');

        Livewire::test(Index::class)
            ->call('openCreateModal')
            ->set('name', 'Kasun Staff')
            ->set('email', 'Kasun@Company.lk')
            ->set('password', 'StaffPass#123')
            ->set('password_confirmation', 'StaffPass#123')
            ->call('createStaff')
            ->assertHasNoErrors();

        $staff = User::where('email', 'kasun@company.lk')->firstOrFail();

        $this->assertSame('Kasun Staff', $staff->name);
        $this->assertSame(UserRole::Staff, $staff->role);
        $this->assertTrue($staff->is_active);
        $this->assertNotNull($staff->email_verified_at);
        $this->assertTrue(Hash::check('StaffPass#123', $staff->password));

        // New staff can access all non-user-management modules
        $this->actingAs($staff)
            ->get(route('company.settings'))
            ->assertOk();

        $this->actingAs($staff)
            ->get(route('quotations.index'))
            ->assertOk();

        $this->actingAs($staff)
            ->get(route('users.index'))
            ->assertForbidden();
    }

    public function test_admin_can_deactivate_and_reactivate_staff_but_not_admin(): void
    {
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->create(['is_active' => true]);

        $this->actingAs($admin);

        Livewire::test(Index::class)
            ->call('toggleActive', $staff->id)
            ->assertHasNoErrors();

        $this->assertFalse($staff->refresh()->is_active);

        Livewire::test(Index::class)
            ->call('toggleActive', $staff->id)
            ->assertHasNoErrors();

        $this->assertTrue($staff->refresh()->is_active);

        Livewire::test(Index::class)
            ->call('toggleActive', $admin->id)
            ->assertForbidden();
    }

    public function test_create_staff_validates_unique_email_and_password_confirmation(): void
    {
        $admin = User::factory()->admin()->create(['email' => 'taken@company.lk']);
        $this->actingAs($admin);

        Livewire::test(Index::class)
            ->set('name', 'Duplicate')
            ->set('email', 'taken@company.lk')
            ->set('password', 'SecretPass#123')
            ->set('password_confirmation', 'Mismatch#123')
            ->call('createStaff')
            ->assertHasErrors(['email', 'password']);
    }

    public function test_deactivating_staff_immediately_deletes_their_database_sessions(): void
    {
        config(['session.driver' => 'database', 'session.table' => 'sessions']);

        $admin = User::factory()->admin()->create();
        $staff = User::factory()->create(['is_active' => true]);

        DB::table('sessions')->insert([
            [
                'id' => 'staff-session-1',
                'user_id' => $staff->id,
                'ip_address' => '127.0.0.1',
                'user_agent' => 'PHPUnit',
                'payload' => 'a:0:{}',
                'last_activity' => time(),
            ],
            [
                'id' => 'admin-session-1',
                'user_id' => $admin->id,
                'ip_address' => '127.0.0.1',
                'user_agent' => 'PHPUnit',
                'payload' => 'a:0:{}',
                'last_activity' => time(),
            ],
        ]);

        $this->actingAs($admin);

        Livewire::test(Index::class)
            ->call('toggleActive', $staff->id)
            ->assertHasNoErrors();

        $this->assertFalse($staff->refresh()->is_active);
        $this->assertDatabaseMissing('sessions', ['id' => 'staff-session-1']);
        $this->assertDatabaseHas('sessions', ['id' => 'admin-session-1']);
    }
}
