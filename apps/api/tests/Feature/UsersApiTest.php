<?php

namespace Tests\Feature;

use App\Mail\AccountInvitationMail;
use App\Models\AccessChange;
use App\Models\Project;
use App\Models\ProjectInvitation;
use App\Models\Task;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UsersApiTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $admin = User::factory()->admin()->create(['name' => 'Ada Admin']);
        Sanctum::actingAs($admin);

        return $admin;
    }

    /** @return array{0: string, 1: string} the email and token in the last invitation sent */
    private function sentLink(): array
    {
        $url = Mail::sent(AccountInvitationMail::class)->last()->url;
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

        return [$query['email'], $query['token']];
    }

    public function test_only_admins_get_in(): void
    {
        $user = User::factory()->create();
        $this->getJson('/api/users')->assertUnauthorized();

        Sanctum::actingAs($user);
        $this->getJson('/api/users')->assertForbidden();
        $this->postJson('/api/users', ['email' => 'x@example.com', 'role' => 'admin'])->assertForbidden();
        $this->patchJson("/api/users/{$user->id}", ['role' => 'admin'])->assertForbidden();
        $this->getJson("/api/users/{$user->id}/changes")->assertForbidden();
        $this->postJson("/api/users/{$user->id}/password-reset")->assertForbidden();
        $this->deleteJson("/api/users/{$user->id}/invitation")->assertForbidden();
        $this->assertFalse($user->fresh()->is_admin);
    }

    public function test_the_list_has_everyone_with_their_projects(): void
    {
        $this->admin();
        $bo = User::factory()->create(['name' => 'Bo']);
        Project::factory()->create(['owner_id' => $bo->id, 'name' => 'Site']);
        User::factory()->create(['name' => 'Cy'])->forceFill(['deactivated_at' => now()])->save();

        $this->getJson('/api/users')->assertOk()
            ->assertJsonCount(3, 'users')
            ->assertJsonPath('users.0.role', 'admin')->assertJsonPath('users.0.is_me', true)
            ->assertJsonPath('users.1.projects.0.name', 'Site')->assertJsonPath('users.1.projects.0.role', 'owner')
            ->assertJsonPath('users.2.status', 'deactivated')
            ->assertJsonPath('projects.0.name', 'Site')
            ->assertJsonMissingPath('users.0.password');
    }

    public function test_inviting_someone_who_then_joins(): void
    {
        Mail::fake();
        $this->admin();
        $project = Project::factory()->create();
        (new ProjectInvitation(['project_id' => $project->id, 'email' => 'new@example.com', 'role' => 'viewer']))->refreshToken()->save();

        $id = $this->postJson('/api/users', ['email' => ' New@Example.com', 'role' => 'admin'])->assertCreated()
            ->assertJsonPath('user.status', 'invited')->assertJsonPath('user.role', 'admin')
            ->assertJsonPath('user.projects.0.role', 'viewer')->assertJsonPath('emailed', true)
            ->assertJsonMissingPath('url')->json('user.id');
        $this->assertDatabaseCount('project_invitations', 0);
        $this->postJson('/api/users', ['email' => 'new@example.com', 'role' => 'member'])->assertJsonValidationErrors('email');
        $this->postJson('/api/auth/register', ['name' => 'N', 'email' => 'new@example.com', 'password' => 'password1', 'password_confirmation' => 'password1'])
            ->assertJsonValidationErrors('email');

        $mail = Mail::sent(AccountInvitationMail::class)->sole();
        $mail->assertSeeInHtml('Ada Admin invited you to Tasklane');
        $mail->assertDontSeeInHtml('is_admin'); // only their name
        [$email, $token] = $this->sentLink();
        $body = ['name' => 'Nia New', 'email' => $email, 'token' => $token, 'password' => 'password1', 'password_confirmation' => 'password1'];
        $this->postJson('/api/auth/accept-invitation', [...$body, 'token' => 'wrong'])->assertJsonValidationErrors('token');
        $this->postJson('/api/auth/accept-invitation', $body)->assertOk()->assertJsonPath('user.name', 'Nia New')->assertJsonStructure(['token']);
        $this->postJson('/api/auth/accept-invitation', $body)->assertJsonValidationErrors('token'); // works once
        $this->postJson('/api/auth/login', ['email' => $email, 'password' => 'password1'])->assertOk();

        $this->getJson("/api/users/$id/changes")->assertOk()->assertJsonPath('0.type', 'joined')->assertJsonPath('1.type', 'invited')->assertJsonPath('1.by', 'Ada Admin');
        $this->deleteJson("/api/users/$id/invitation")->assertNotFound(); // too late to cancel
        $this->assertDatabaseHas('users', ['id' => $id]);
    }

    public function test_resending_replaces_the_link_and_links_expire(): void
    {
        Mail::fake();
        $this->admin();
        $id = $this->postJson('/api/users', ['email' => 'new@example.com', 'role' => 'member'])->json('user.id');
        [$email, $old] = $this->sentLink();
        $this->postJson("/api/users/$id/invitation")->assertOk();
        [, $new] = $this->sentLink();
        $body = ['name' => 'N', 'email' => $email, 'password' => 'password1', 'password_confirmation' => 'password1'];

        $this->postJson('/api/auth/accept-invitation', [...$body, 'token' => $old])->assertJsonValidationErrors('token');
        $this->travel(15)->days();
        $this->postJson('/api/auth/accept-invitation', [...$body, 'token' => $new])->assertJsonValidationErrors('token');
        $this->getJson('/api/users')->assertJsonPath('users.1.invitation_expired', true);
    }

    public function test_cancelling_an_invitation(): void
    {
        Mail::fake();
        $this->admin();
        $id = $this->postJson('/api/users', ['email' => 'new@example.com', 'role' => 'member'])->json('user.id');
        [$email, $token] = $this->sentLink();

        $this->patchJson("/api/users/$id", ['active' => false])->assertJsonValidationErrors('active');
        $this->deleteJson("/api/users/$id/invitation")->assertNoContent();
        $this->assertDatabaseMissing('users', ['id' => $id]);
        $this->postJson('/api/auth/accept-invitation', ['name' => 'N', 'email' => $email, 'token' => $token, 'password' => 'password1', 'password_confirmation' => 'password1'])
            ->assertJsonValidationErrors('token');
    }

    public function test_the_link_comes_back_when_email_is_not_set_up(): void
    {
        Mail::fake();
        config(['mail.default' => 'log']);
        $this->admin();
        $this->assertStringContainsString('/join?token=', $this->postJson('/api/users', ['email' => 'new@example.com', 'role' => 'member'])
            ->assertJsonPath('emailed', false)->json('url'));
    }

    public function test_an_invited_person_can_join_through_a_password_reset(): void
    {
        Mail::fake();
        Notification::fake();
        $this->admin();
        $this->postJson('/api/users', ['email' => 'new@example.com', 'role' => 'member']);
        $user = User::firstWhere('email', 'new@example.com');
        $this->postJson('/api/auth/forgot-password', ['email' => $user->email])->assertOk();

        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $mail) use ($user) {
            $this->postJson('/api/auth/reset-password', ['token' => $mail->token, 'email' => $user->email, 'password' => 'password1', 'password_confirmation' => 'password1'])->assertOk();

            return true;
        });
        $this->assertFalse($user->fresh()->isInvited());
        $this->assertDatabaseCount('user_invitation_tokens', 0);
    }

    public function test_changing_account_roles_keeps_one_admin(): void
    {
        $admin = $this->admin();
        $bo = User::factory()->create();
        // Neither of these could take over
        User::factory()->admin()->create()->forceFill(['deactivated_at' => now()])->save();
        User::factory()->admin()->create()->forceFill(['invited_at' => now()])->save();

        $this->patchJson("/api/users/{$admin->id}", ['role' => 'member'])->assertJsonValidationErrors('role');
        $this->patchJson("/api/users/{$bo->id}", ['role' => 'owner'])->assertJsonValidationErrors('role');
        $this->patchJson("/api/users/{$bo->id}", ['role' => 'admin'])->assertOk()->assertJsonPath('role', 'admin');
        $this->patchJson("/api/users/{$bo->id}", ['role' => 'admin'])->assertOk(); // no change, not recorded
        $this->assertSame(1, AccessChange::where('user_id', $bo->id)->count());
        $this->patchJson("/api/users/{$admin->id}", ['role' => 'member'])->assertOk();
        $this->assertFalse($admin->fresh()->is_admin);
    }

    public function test_deactivating_logs_someone_out_and_keeps_their_work(): void
    {
        $bo = User::factory()->create(['password' => 'password1']);
        $project = Project::factory()->create(['owner_id' => $bo->id]);
        $task = Task::factory()->create(['project_id' => $project->id, 'assignee_id' => $bo->id]);
        $token = $bo->createToken('web')->plainTextToken;
        $this->withToken($token)->getJson('/api/auth/me')->assertOk();
        $this->assertNotNull($bo->fresh()->last_active_at);
        $this->app['auth']->forgetGuards();
        $this->flushHeaders();

        $admin = $this->admin();
        $this->patchJson("/api/users/{$admin->id}", ['active' => false])->assertJsonValidationErrors('active');
        $this->patchJson("/api/users/{$bo->id}", ['active' => false])->assertOk()->assertJsonPath('status', 'deactivated');
        $this->assertSame($bo->id, $task->fresh()->assignee_id);
        $this->assertSame(0, $bo->tokens()->count());
        $this->postJson('/api/auth/login', ['email' => $bo->email, 'password' => 'password1'])
            ->assertJsonPath('errors.email.0', 'This account has been deactivated. Ask an admin to turn it back on.');
        $this->assertStringNotContainsString('deactivated', $this->postJson('/api/auth/login', ['email' => $bo->email, 'password' => 'wrong'])->assertUnprocessable()->content());
        $this->postJson("/api/users/{$bo->id}/password-reset")->assertJsonValidationErrors('user');
        // They keep the task, but nobody can give them another
        $this->patchJson("/api/tasks/{$task->id}", ['title' => 'New', 'assignee_id' => $bo->id])->assertOk();
        $this->postJson("/api/projects/{$project->id}/tasks", ['title' => 'T', 'assignee_id' => $bo->id])->assertJsonValidationErrors('assignee_id');

        // A token made some other way doesn't work either
        $stray = $bo->createToken('web')->plainTextToken;
        $this->app['auth']->forgetGuards();
        $this->withToken($stray)->getJson('/api/auth/me')->assertUnauthorized();
        $this->flushHeaders();

        Sanctum::actingAs($admin);
        $this->patchJson("/api/users/{$bo->id}", ['active' => true])->assertOk()->assertJsonPath('status', 'active');
        $this->postJson('/api/auth/login', ['email' => $bo->email, 'password' => 'password1'])->assertOk();
    }

    public function test_deactivated_admins_cannot_open_the_panel(): void
    {
        $admin = User::factory()->admin()->create();
        $admin->forceFill(['deactivated_at' => now()])->save();
        $this->actingAs($admin)->get('/admin')->assertForbidden();
    }

    public function test_deactivated_people_get_no_reset_email(): void
    {
        Notification::fake();
        $bo = User::factory()->create();
        $bo->forceFill(['deactivated_at' => now()])->save();
        $this->postJson('/api/auth/forgot-password', ['email' => $bo->email])->assertOk();
        Notification::assertNothingSent();
    }

    public function test_sending_a_password_reset(): void
    {
        Notification::fake();
        $this->admin();
        $bo = User::factory()->create();
        $this->postJson("/api/users/{$bo->id}/password-reset")->assertOk()->assertJsonPath('emailed', true);
        Notification::assertSentTo($bo, ResetPassword::class);
        $this->postJson("/api/users/{$bo->id}/password-reset")->assertJsonValidationErrors('user'); // too soon
        $this->assertDatabaseHas('access_changes', ['user_id' => $bo->id, 'type' => 'password_reset_sent']);
    }
}
