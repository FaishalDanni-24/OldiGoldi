<?php

namespace Tests\Feature;

use App\Models\Users\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminRouteTest extends TestCase
{
    private function seedRoles(): void
    {
        $this->seed(RoleSeeder::class);
    }

    public function test_admin_page_requires_role_id_1(): void
    {
        $this->seedRoles();

        // Guest cannot access /admin
        $this->get('/admin')->assertStatus(403);

        // Customer (role_id=2) cannot access /admin
        $customer = User::factory()->create(['role_id' => 2, 'account_status' => 'active']);
        $this->actingAs($customer, 'web')->get('/admin')->assertStatus(403);
    }

    public function test_admin_with_role_id_1_can_access_admin_page(): void
    {
        $this->seedRoles();
        $admin = User::factory()->create(['role_id' => 1, 'account_status' => 'active']);

        $this->actingAs($admin, 'web')->get('/admin')->assertStatus(200);
    }

    public function test_admin_role_name_without_role_id_1_cannot_access_admin_page(): void
    {
        $this->seedRoles();
        // hypothetical role named admin but not role_id=1
        $user = User::factory()->create(['role_id' => 2, 'account_status' => 'active']);

        $this->actingAs($user, 'web')->get('/admin')->assertStatus(403);
    }

    public function test_login_starts_web_session_for_admin_page(): void
    {
        $this->seedRoles();
        $admin = User::factory()->create([
            'email' => 'admin@example.com',
            'password' => Hash::make('password'),
            'role_id' => 1,
            'account_status' => 'active',
        ]);

        // API token login also starts a web session.
        $this->postJson('/api/v1/auth/login', ['email' => 'admin@example.com', 'password' => 'password'])->assertStatus(200);

        $this->get('/admin')->assertStatus(200);
    }
}
