<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class UserControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test that the currently logged-in admin is excluded from the manage users list.
     */
    public function test_logged_in_user_is_not_shown_in_user_management(): void
    {
        // Create an admin user who will be logged in
        $admin = User::factory()->create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'role' => 'admin',
        ]);

        // Create another user
        $otherUser = User::factory()->create([
            'name' => 'Other Staff',
            'email' => 'staff@example.com',
            'role' => 'rider',
        ]);

        $this->actingAs($admin);

        $response = $this->get(route('admin.users.index'));

        $response->assertOk();

        // Assert using Inertia
        $response->assertInertia(fn (Assert $page) => $page
            ->component('admin/users/Index')
            ->has('users.data', 1)
            ->where('users.data.0.email', 'staff@example.com')
            ->where('users.data.0.id', $otherUser->id)
        );
    }

    /**
     * Test that an admin can create a customer user.
     */
    public function test_admin_can_create_customer_user(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);

        $response = $this->post(route('admin.users.store'), [
            'name' => 'Customer User',
            'email' => 'newcustomer@example.com',
            'phone' => '01888123456',
            'role' => 'customer',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'is_active' => true,
        ]);

        $response->assertRedirect(route('admin.users.index'));
        $this->assertDatabaseHas('users', [
            'email' => 'newcustomer@example.com',
            'role' => 'customer',
        ]);
    }
}
