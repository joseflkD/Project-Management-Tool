<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_can_register_and_gets_a_token(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'Ada Lovelace',
            'email' => 'Ada@Example.test',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
        ]);

        $response->assertCreated()
            ->assertJsonStructure(['token', 'user' => ['id', 'name', 'email', 'role']])
            ->assertJsonPath('user.email', 'ada@example.test')
            ->assertJsonPath('user.role', 'Member');

        $this->assertDatabaseHas('users', ['email' => 'ada@example.test', 'is_admin' => false]);
    }

    public function test_registration_cannot_make_an_admin(): void
    {
        $this->postJson('/api/auth/register', [
            'name' => 'Mallory',
            'email' => 'mallory@example.test',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
            'is_admin' => true,
        ])->assertCreated();

        $this->assertFalse(User::where('email', 'mallory@example.test')->first()->is_admin);
    }

    public function test_registration_validates_input(): void
    {
        User::factory()->create(['email' => 'taken@example.test']);

        $this->postJson('/api/auth/register', [
            'name' => '',
            'email' => 'taken@example.test',
            'password' => 'secret-password',
            'password_confirmation' => 'different',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'password']);
    }

    public function test_a_user_can_log_in(): void
    {
        $user = User::factory()->create(['email' => 'grace@example.test']);

        $this->postJson('/api/auth/login', [
            'email' => 'Grace@example.test',
            'password' => 'password',
        ])->assertOk()
            ->assertJsonStructure(['token', 'user'])
            ->assertJsonPath('user.id', $user->id);
    }

    public function test_login_fails_with_a_wrong_password(): void
    {
        User::factory()->create(['email' => 'grace@example.test']);

        $this->postJson('/api/auth/login', [
            'email' => 'grace@example.test',
            'password' => 'wrong-password',
        ])->assertUnprocessable()
            ->assertJsonPath('message', __('auth.failed'));
    }

    public function test_me_returns_the_user_for_a_valid_token(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('web')->plainTextToken;

        $this->withToken($token)->getJson('/api/auth/me')
            ->assertOk()
            ->assertExactJson([
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => 'Member',
                'customers' => 'none',
            ]);
    }

    public function test_me_requires_a_token(): void
    {
        $this->getJson('/api/auth/me')->assertUnauthorized();
    }

    public function test_logout_revokes_the_token(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('web')->plainTextToken;

        $this->withToken($token)->postJson('/api/auth/logout')->assertNoContent();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_dashboard_endpoints_require_auth_and_respond(): void
    {
        foreach (['/api/dashboard/stats', '/api/dashboard/activity', '/api/tasks/my'] as $path) {
            $this->getJson($path)->assertUnauthorized();
        }

        $token = User::factory()->create()->createToken('web')->plainTextToken;

        foreach (['/api/dashboard/stats', '/api/dashboard/activity', '/api/tasks/my'] as $path) {
            $this->withToken($token)->getJson($path)->assertOk();
        }
    }
}
