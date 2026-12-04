<?php

namespace Tests\Feature;

use App\Models\Users\Role;
use App\Models\Users\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    private function seedRoles(): void
    {
        $this->seed(RoleSeeder::class);
    }

    public function test_register_creates_customer_and_returns_token(): void
    {
        $this->seedRoles();

        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'New Customer',
            'email' => 'new@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.role_id', 2)
            ->assertJsonStructure(['message', 'data', 'token']);

        $this->assertDatabaseHas('users', [
            'email' => 'new@example.com',
            'role_id' => 2,
            'account_status' => User::STATUS_ACTIVE,
        ]);

        $user = User::where('email', 'new@example.com')->firstOrFail();
        $this->assertTrue(Hash::check('secret123', $user->password));
        $this->assertNotEquals('secret123', $user->password);
    }

    public function test_register_ignores_role_id_and_never_grants_admin(): void
    {
        $this->seedRoles();

        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Escalation Attempt',
            'email' => 'escalate@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'role_id' => 1,
        ]);

        $response->assertStatus(201)->assertJsonPath('data.role_id', 2);

        $user = User::where('email', 'escalate@example.com')->firstOrFail();
        $this->assertSame(2, (int) $user->role_id);
        $this->assertFalse($user->isAdmin());
    }

    public function test_register_returns_422_on_empty_payload(): void
    {
        $this->seedRoles();

        $this->postJson('/api/v1/auth/register', [])->assertStatus(422);
    }

    public function test_register_returns_422_when_password_confirmation_mismatches(): void
    {
        $this->seedRoles();

        $this->postJson('/api/v1/auth/register', [
            'name' => 'X',
            'email' => 'x@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'different',
        ])->assertStatus(422);
    }

    public function test_register_returns_422_on_duplicate_email(): void
    {
        $this->seedRoles();
        User::factory()->create(['email' => 'dup@example.com']);

        $this->postJson('/api/v1/auth/register', [
            'name' => 'X',
            'email' => 'dup@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertStatus(422);
    }

    public function test_login_returns_token_for_active_user(): void
    {
        $this->seedRoles();
        $user = User::factory()->create([
            'email' => 'login@example.com',
            'password' => Hash::make('secret123'),
            'account_status' => User::STATUS_ACTIVE,
            'role_id' => 2,
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'login@example.com',
            'password' => 'secret123',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.user_id', $user->user_id)
            ->assertJsonStructure(['token']);
    }

    public function test_login_returns_401_for_invalid_credentials(): void
    {
        $this->seedRoles();
        User::factory()->create([
            'email' => 'login@example.com',
            'password' => Hash::make('secret123'),
            'account_status' => User::STATUS_ACTIVE,
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'login@example.com',
            'password' => 'wrong-password',
        ])->assertStatus(401);
    }

    public function test_login_returns_403_for_inactive_account(): void
    {
        $this->seedRoles();
        User::factory()->create([
            'email' => 'blocked@example.com',
            'password' => Hash::make('secret123'),
            'account_status' => User::STATUS_BLOCKED,
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'blocked@example.com',
            'password' => 'secret123',
        ])->assertStatus(403);
    }

    public function test_login_returns_422_on_missing_credentials(): void
    {
        $this->postJson('/api/v1/auth/login', [])->assertStatus(422);
    }

    public function test_me_returns_current_user_with_role(): void
    {
        $this->seedRoles();
        $user = User::factory()->create(['role_id' => 2, 'account_status' => User::STATUS_ACTIVE]);

        $this->actingAs($user, 'sanctum')->getJson('/api/v1/auth/me')
            ->assertStatus(200)
            ->assertJsonPath('data.user_id', $user->user_id)
            ->assertJsonPath('data.role_id', 2)
            ->assertJsonPath('data.role.role_name', 'customer');
    }

    public function test_me_returns_401_when_unauthenticated(): void
    {
        $this->getJson('/api/v1/auth/me')->assertStatus(401);
    }

    public function test_logout_revokes_current_token(): void
    {
        $this->seedRoles();
        $user = User::factory()->create(['role_id' => 2, 'account_status' => User::STATUS_ACTIVE]);
        $token = $user->createToken('web')->plainTextToken;

        $this->withToken($token)->postJson('/api/v1/auth/logout')->assertStatus(200);

        // Token is revoked in the database.
        $this->assertDatabaseMissing('personal_access_tokens', ['tokenable_id' => $user->user_id]);

        // And a subsequent request with the revoked token is rejected.
        app('auth')->forgetGuards();
        $this->withToken($token)->getJson('/api/v1/auth/me')->assertStatus(401);
    }

    public function test_admin_endpoints_return_401_when_unauthenticated(): void
    {
        $this->getJson('/api/v1/admin/users')->assertStatus(401);
    }

    public function test_admin_endpoints_return_403_for_customer(): void
    {
        $this->seedRoles();
        $customer = User::factory()->create(['role_id' => 2, 'account_status' => User::STATUS_ACTIVE]);

        $this->actingAs($customer, 'sanctum')->getJson('/api/v1/admin/users')->assertStatus(403);
    }

    public function test_admin_role_name_without_role_id_1_is_forbidden(): void
    {
        // A role literally named 'admin' but not role_id === 1 must NOT grant access.
        $role = Role::factory()->create(['role_name' => 'admin', 'role_id' => 999]);
        $user = User::factory()->create(['role_id' => $role->role_id, 'account_status' => User::STATUS_ACTIVE]);

        $this->assertFalse($user->isAdmin());
        $this->actingAs($user, 'sanctum')->getJson('/api/v1/admin/users')->assertStatus(403);
    }

    public function test_admin_with_role_id_1_is_allowed(): void
    {
        $this->seedRoles();
        $admin = User::factory()->create(['role_id' => 1, 'account_status' => User::STATUS_ACTIVE]);

        $this->assertTrue($admin->isAdmin());
        $this->actingAs($admin, 'sanctum')->getJson('/api/v1/admin/users')->assertStatus(200);
    }
}
