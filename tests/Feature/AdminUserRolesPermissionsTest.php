<?php

namespace Tests\Feature;

use App\Models\Users\Role;
use App\Models\Users\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminUserRolesPermissionsTest extends TestCase
{
    use RefreshDatabase;

    private function admin(array $attributes = []): User
    {
        if (Role::query()->count() === 0) {
            $this->seed(RoleSeeder::class);
        }

        return User::factory()->create(array_merge(['role_id' => 1, 'account_status' => 'active'], $attributes));
    }

    private function customer(array $attributes = []): User
    {
        if (Role::query()->count() === 0) {
            $this->seed(RoleSeeder::class);
        }

        return User::factory()->create(array_merge(['role_id' => 2, 'account_status' => 'active'], $attributes));
    }

    public function test_admin_users_list_show_search_filters_role_status_and_pagination(): void
    {
        $admin = $this->admin(['name' => 'Admin Root']);
        $customer = $this->customer(['name' => 'Customer Search', 'email' => 'customer-search@example.com', 'phone_number' => '081234', 'account_status' => 'blocked']);
        User::factory()->create(['role_id' => 2, 'name' => 'Other', 'account_status' => 'active']);

        $this->actingAs($admin, 'sanctum')->getJson('/api/v1/admin/users')->assertStatus(200)->assertJsonStructure(['data']);
        $this->actingAs($admin, 'sanctum')->getJson('/api/v1/admin/users/'.$customer->user_id)
            ->assertStatus(200)
            ->assertJsonPath('data.user_id', $customer->user_id)
            ->assertJsonPath('data.role.role_name', 'customer')
            ->assertJsonPath('data.role_id', 2)
            ->assertJsonPath('data.account_status', 'blocked');

        $this->actingAs($admin, 'sanctum')->getJson('/api/v1/admin/users?search=Customer+Search')->assertStatus(200)->assertJsonFragment(['user_id' => $customer->user_id]);
        $this->actingAs($admin, 'sanctum')->getJson('/api/v1/admin/users?search=customer-search@example.com')->assertStatus(200)->assertJsonFragment(['user_id' => $customer->user_id]);
        $this->actingAs($admin, 'sanctum')->getJson('/api/v1/admin/users?role_id=2&account_status=blocked')->assertStatus(200)->assertJsonFragment(['user_id' => $customer->user_id]);
        $this->actingAs($admin, 'sanctum')->getJson('/api/v1/admin/users?role_id=1&account_status=active')->assertStatus(200)->assertJsonFragment(['user_id' => $admin->user_id]);
        $this->actingAs($admin, 'sanctum')->getJson('/api/v1/admin/users?per_page=1')->assertStatus(200)->assertJsonCount(1, 'data');

        $this->actingAs($admin, 'sanctum')->getJson('/api/v1/roles')->assertStatus(200);
    }

    public function test_admin_can_update_user_status_and_role_with_role_id(): void
    {
        $admin = $this->admin();
        $customer = $this->customer();

        $this->actingAs($admin, 'sanctum')->patchJson('/api/v1/admin/users/'.$customer->user_id.'/status', ['account_status' => 'blocked'])
            ->assertStatus(200)->assertJsonPath('data.account_status', 'blocked');
        $this->assertDatabaseHas('users', ['user_id' => $customer->user_id, 'account_status' => 'blocked']);

        $this->actingAs($admin, 'sanctum')->patchJson('/api/v1/admin/users/'.$customer->user_id.'/status', ['account_status' => 'pending_verification'])->assertStatus(200);
        $this->actingAs($admin, 'sanctum')->patchJson('/api/v1/admin/users/'.$customer->user_id.'/status', ['account_status' => 'active'])->assertStatus(200);

        $this->actingAs($admin, 'sanctum')->patchJson('/api/v1/admin/users/'.$customer->user_id.'/role', ['role_id' => 1])
            ->assertStatus(200)->assertJsonPath('data.role_id', 1);
        $this->assertDatabaseHas('users', ['user_id' => $customer->user_id, 'role_id' => 1]);
    }

    public function test_user_status_and_role_validation(): void
    {
        $admin = $this->admin();
        $customer = $this->customer();

        $this->actingAs($admin, 'sanctum')->patchJson('/api/v1/admin/users/'.$customer->user_id.'/status', ['account_status' => 'nope'])->assertStatus(422);
        $this->actingAs($admin, 'sanctum')->patchJson('/api/v1/admin/users/'.$customer->user_id.'/role', [])->assertStatus(422);
        $this->actingAs($admin, 'sanctum')->patchJson('/api/v1/admin/users/'.$customer->user_id.'/role', ['role_id' => 999999])->assertStatus(422);
        $this->actingAs($admin, 'sanctum')->patchJson('/api/v1/admin/users/'.$customer->user_id.'/role', ['role_id' => 1, 'extra' => 'x'])->assertStatus(200); // extra fields are ignored
    }

    public function test_permissions_require_admin_and_non_admin_cannot_escalate_role_id_1(): void
    {
        $customer = $this->customer();

        $this->getJson('/api/v1/admin/users')->assertStatus(401);
        $this->getJson('/api/v1/admin/users/1')->assertStatus(401);
        $this->patchJson('/api/v1/admin/users/1/status', ['account_status' => 'active'])->assertStatus(401);
        $this->patchJson('/api/v1/admin/users/1/role', ['role_id' => 1])->assertStatus(401);

        $this->actingAs($customer, 'sanctum')->getJson('/api/v1/admin/users')->assertStatus(403);
        $this->actingAs($customer, 'sanctum')->getJson('/api/v1/admin/users/1')->assertStatus(403);
        $this->actingAs($customer, 'sanctum')->patchJson('/api/v1/admin/users/1/status', ['account_status' => 'blocked'])->assertStatus(403);
        $this->actingAs($customer, 'sanctum')->patchJson('/api/v1/admin/users/1/role', ['role_id' => 1])->assertStatus(403); // no `role_id=1` escalation
        $this->actingAs($customer, 'sanctum')->patchJson('/api/v1/admin/users/'.$customer->user_id.'/role', ['role_id' => 1])->assertStatus(403);

        $this->actingAs($customer, 'sanctum')->patchJson('/api/v1/me', ['role_id' => 1, 'name' => 'No Escalation'])->assertStatus(200); // `/me` only validated profile fields
        $customer->refresh();
        $this->assertSame(2, $customer->role_id);
    }

    public function test_self_disable_self_demotion_and_last_admin_are_protected(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin, 'sanctum')->patchJson('/api/v1/admin/users/'.$admin->user_id.'/status', ['account_status' => 'blocked'])
            ->assertStatus(422); // self-disable + last admin
        $this->actingAs($admin, 'sanctum')->patchJson('/api/v1/admin/users/'.$admin->user_id.'/status', ['account_status' => 'pending_verification'])->assertStatus(422);
        $this->actingAs($admin, 'sanctum')->patchJson('/api/v1/admin/users/'.$admin->user_id.'/role', ['role_id' => 2])->assertStatus(422); // self-demotion + last admin

        $admin->refresh();
        $this->assertSame(1, $admin->role_id);
        $this->assertSame('active', $admin->account_status);
    }

    public function test_last_admin_cannot_be_disabled_or_demoted_by_another_admin(): void
    {
        $admin = $this->admin(['email' => 'target-admin@example.com']);
        $otherAdmin = User::factory()->create(['role_id' => 1, 'account_status' => 'active', 'email' => 'other-admin@example.com']);

        // Remove actor admin leaving target as last admin; `actingAs` does not re-check deletion for this request.
        $otherAdmin->delete();

        $this->actingAs($otherAdmin, 'sanctum')->patchJson('/api/v1/admin/users/'.$admin->user_id.'/status', ['account_status' => 'blocked'])
            ->assertStatus(422);
    }

    public function test_real_profile_settings_are_available_and_patch_me_updates_admin_profile_only(): void
    {
        $admin = $this->admin(['name' => 'Admin Old']);

        $rendered = $this->actingAs($admin, 'web')->followingRedirects()->get(route('akun.settings'));
        $rendered->assertStatus(200);
        $rendered->assertSee('id="account-settings-form"', false);
        $rendered->assertSee('id="set-name"', false);
        $rendered->assertSee('id="set-email"', false);
        $rendered->assertSee('id="set-phone"', false);
        $this->assertStringContainsString('OG.api.updateProfile', file_get_contents(resource_path('js/app.js')));

        $this->actingAs($admin, 'sanctum')->patchJson('/api/v1/me', [
            'name' => 'Admin Updated',
            'email' => 'admin-updated@example.com',
            'phone_number' => '081234567890',
            'role_id' => 2,
        ])->assertStatus(200)->assertJsonPath('data.name', 'Admin Updated');

        $admin->refresh();
        $this->assertSame('Admin Updated', $admin->name);
        $this->assertSame('admin-updated@example.com', $admin->email);
        $this->assertSame(1, $admin->role_id); // separate from shop settings; no role escalation through `/me`
    }

    public function test_admin_users_page_renders(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin, 'web')->get(route('admin.users'));
        $response->assertStatus(200);
        $response->assertSee('id="admin-users-container"', false);
        $response->assertSee('id="admin-user-search"', false);
        $response->assertSee('id="admin-user-role"', false);
        $response->assertSee('id="admin-user-status"', false);
        $response->assertSee('id="admin-user-pagination"', false);
        $response->assertSee('.view-user', false);
    }
}
