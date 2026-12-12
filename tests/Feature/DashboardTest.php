<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_root_redirects_to_dashboard(): void
    {
        $this->get(route('home'))->assertRedirect('/dashboard');
    }

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $response = $this->get(route('dashboard'));
        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_users_can_visit_the_dashboard(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->get(route('dashboard'));

        $response
            ->assertOk()
            ->assertSee('Dashboard')
            ->assertSee('Total quotations')
            ->assertSee('Created this month')
            ->assertSee('Pending (Draft + Sent)')
            ->assertSee('Accepted')
            ->assertSee('Recent Quotations')
            ->assertSee('Create Quotation')
            ->assertSee('All Quotations')
            ->assertSee('Customers')
            ->assertSee('Product Catalogue')
            ->assertSee('Settings');
    }
}
