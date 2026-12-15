<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Support\DeviceName;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountApiTest extends TestCase
{
    use RefreshDatabase;

    private User $me;

    protected function setUp(): void
    {
        parent::setUp();
        $this->me = User::factory()->create(['name' => 'Me', 'email' => 'me@example.com', 'password' => 'old-password']);
    }

    /** Log in for real, so the request has a current token like the web app does. */
    private function asMe(string $device = 'Chrome on Windows'): array
    {
        $token = $this->me->createToken($device);

        return ['Authorization' => "Bearer {$token->plainTextToken}", 'id' => $token->accessToken->id];
    }

    private function send(array $auth, string $method, string $uri, array $data = [])
    {
        $this->app['auth']->forgetGuards(); // each request authenticates afresh

        return $this->json($method, $uri, $data, ['Authorization' => $auth['Authorization']]);
    }

    public function test_login_names_the_session_after_the_device(): void
    {
        $this->withHeader('User-Agent', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Safari/537.36 Edg/131.0')
            ->postJson('/api/auth/login', ['email' => 'me@example.com', 'password' => 'old-password'])
            ->assertOk();

        $this->assertSame('Edge on Windows', $this->me->tokens()->first()->name);
        $this->assertSame('Safari on iPhone', DeviceName::from('Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 Version/18.0 Mobile/15E148 Safari/604.1'));
        $this->assertSame('Unknown device', DeviceName::from(null));
    }

    public function test_change_name_freely_but_email_needs_the_password(): void
    {
        $me = $this->asMe();

        $this->send($me, 'PATCH', '/api/account/profile', ['name' => '  New Name ', 'email' => 'me@example.com'])
            ->assertOk()
            ->assertJsonPath('name', 'New Name');

        $this->send($me, 'PATCH', '/api/account/profile', ['name' => 'New Name', 'email' => 'new@example.com'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.current_password.0', 'Enter your current password to change your email.');

        $this->send($me, 'PATCH', '/api/account/profile', ['name' => 'New Name', 'email' => 'new@example.com', 'current_password' => 'nope'])
            ->assertJsonPath('errors.current_password.0', "That isn't your current password.");

        $this->send($me, 'PATCH', '/api/account/profile', ['name' => 'New Name', 'email' => 'NEW@example.com', 'current_password' => 'old-password'])
            ->assertOk()
            ->assertJsonPath('email', 'new@example.com');
    }

    public function test_email_must_be_free(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->send($this->asMe(), 'PATCH', '/api/account/profile', ['name' => 'Me', 'email' => 'taken@example.com', 'current_password' => 'old-password'])
            ->assertJsonPath('errors.email.0', 'Another account already uses this email.');
    }

    public function test_changing_the_password_logs_out_other_sessions(): void
    {
        $this->asMe('Safari on iPhone');
        $me = $this->asMe();

        $this->send($me, 'PUT', '/api/account/password', ['current_password' => 'wrong', 'password' => 'brand-new-pass', 'password_confirmation' => 'brand-new-pass'])
            ->assertJsonPath('errors.current_password.0', "That isn't your current password.");

        $this->send($me, 'PUT', '/api/account/password', ['current_password' => 'old-password', 'password' => 'brand-new-pass', 'password_confirmation' => 'brand-new-pass'])
            ->assertOk()
            ->assertJsonPath('logged_out', 1);

        $this->assertTrue(Hash::check('brand-new-pass', $this->me->fresh()->password));
        $this->assertSame([$me['id']], $this->me->tokens()->pluck('id')->all());
    }

    public function test_list_and_end_sessions(): void
    {
        $phone = $this->asMe('Safari on iPhone');
        $this->asMe('web');
        $me = $this->asMe();

        $this->send($me, 'GET', '/api/account/sessions')
            ->assertOk()
            ->assertJsonCount(3)
            ->assertJsonPath('0.current', true)
            ->assertJsonPath('0.device', 'Chrome on Windows')
            ->assertJsonFragment(['device' => 'Unknown device']);

        $this->send($me, 'DELETE', "/api/account/sessions/{$phone['id']}")->assertNoContent();
        $this->send($me, 'DELETE', "/api/account/sessions/{$me['id']}")->assertNotFound(); // log out instead
        $this->send($me, 'DELETE', '/api/account/sessions')->assertOk()->assertJsonPath('logged_out', 1);
        $this->assertSame(1, $this->me->tokens()->count());

        // Someone else's session isn't yours to end
        $other = User::factory()->create()->createToken('x')->accessToken;
        $this->send($me, 'DELETE', "/api/account/sessions/{$other->id}")->assertNotFound();
    }

    public function test_delete_account(): void
    {
        $solo = Project::factory()->create(['owner_id' => $this->me->id]);
        $theirs = Project::factory()->create();
        $theirs->members()->attach($this->me, ['role' => 'member']);
        $task = Task::factory()->for($theirs)->create(['assignee_id' => $this->me->id]);
        $me = $this->asMe();

        $this->send($me, 'DELETE', '/api/account', ['password' => 'nope'])
            ->assertJsonPath('errors.password.0', "That isn't your password.");

        $this->send($me, 'DELETE', '/api/account', ['password' => 'old-password'])->assertNoContent();

        $this->assertModelMissing($this->me);
        $this->assertModelMissing($solo);
        $this->assertModelExists($theirs);
        $this->assertNull($task->fresh()->assignee_id);
    }

    public function test_cant_delete_while_owning_a_shared_project_or_as_the_last_admin(): void
    {
        $shared = Project::factory()->create(['owner_id' => $this->me->id, 'name' => 'Shared one']);
        $shared->members()->attach(User::factory()->create(), ['role' => 'member']);
        $me = $this->asMe();

        $this->send($me, 'DELETE', '/api/account', ['password' => 'old-password'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.password.0', fn ($m) => str_contains($m, '(Shared one)'));

        $shared->delete();
        $this->me->forceFill(['is_admin' => true])->save();

        $this->send($me, 'DELETE', '/api/account', ['password' => 'old-password'])
            ->assertJsonPath('errors.password.0', "You're the only admin. Make someone else an admin in the admin panel first.");
        $this->assertModelExists($this->me);
    }
}
