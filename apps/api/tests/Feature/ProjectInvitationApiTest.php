<?php

namespace Tests\Feature;

use App\Mail\ProjectInvitationMail;
use App\Models\Project;
use App\Models\ProjectInvitation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProjectInvitationApiTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.frontend_url' => 'https://web.test']);
        Mail::fake();

        $this->owner = User::factory()->create(['name' => 'Olive Owner']);
        $this->project = Project::factory()->create(['owner_id' => $this->owner->id, 'name' => 'Launch']);
        Sanctum::actingAs($this->owner);
    }

    /** Invite someone and return the link's token, as the email would carry it. */
    private function invite(string $email = 'new@example.com'): string
    {
        $this->postJson("/api/projects/{$this->project->id}/members", ['email' => $email])->assertCreated();

        return ProjectInvitation::where('email', strtolower($email))->firstOrFail()->token;
    }

    public function test_inviting_someone_without_an_account_emails_them_a_link(): void
    {
        $this->postJson("/api/projects/{$this->project->id}/members", ['email' => 'New@Example.com'])
            ->assertCreated()
            ->assertJsonPath('invited', ['email' => 'new@example.com', 'emailed' => true])
            ->assertJsonCount(1, 'members')
            ->assertJsonPath('invitations.0.email', 'new@example.com')
            ->assertJsonPath('invitations.0.invited_by', 'Olive Owner')
            ->assertJsonPath('invitations.0.expired', false);

        $invitation = ProjectInvitation::sole();
        $this->assertStringStartsWith('https://web.test/invite/', $invitation->url());
        $this->assertNotSame($invitation->token, $invitation->getRawOriginal('token')); // stored encrypted

        Mail::assertSent(ProjectInvitationMail::class, function (ProjectInvitationMail $mail) use ($invitation) {
            $mail->assertSeeInHtml($invitation->url(), false);
            $mail->assertSeeInHtml('Launch');

            return $mail->hasTo('new@example.com') && $mail->envelope()->subject === 'Olive Owner invited you to Launch on Tasklane';
        });

        // Inviting the same address twice explains instead
        $this->postJson("/api/projects/{$this->project->id}/members", ['email' => 'new@example.com'])
            ->assertJsonPath('errors.email.0', "You've already invited new@example.com. Resend or copy the invitation below.");
    }

    public function test_a_broken_mail_server_still_keeps_the_invitation(): void
    {
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('SMTP down'));

        $this->postJson("/api/projects/{$this->project->id}/members", ['email' => 'new@example.com'])
            ->assertCreated()
            ->assertJsonPath('invited.emailed', false)
            ->assertJsonCount(1, 'invitations');
    }

    public function test_without_a_mail_service_it_says_the_email_was_not_sent(): void
    {
        config(['mail.default' => 'log']);

        $this->postJson("/api/projects/{$this->project->id}/members", ['email' => 'new@example.com'])
            ->assertCreated()
            ->assertJsonPath('invited.emailed', false);
    }

    public function test_only_the_owner_sees_and_manages_invitations(): void
    {
        $this->invite();
        $member = User::factory()->create();
        $this->project->members()->attach($member, ['role' => 'member']);
        $invitation = ProjectInvitation::sole();

        $this->getJson("/api/projects/{$this->project->id}")->assertJsonCount(1, 'invitations');

        Sanctum::actingAs($member);
        $this->getJson("/api/projects/{$this->project->id}")->assertJsonMissingPath('invitations');
        $this->postJson("/api/projects/{$this->project->id}/invitations/{$invitation->id}/resend")->assertForbidden();
        $this->deleteJson("/api/projects/{$this->project->id}/invitations/{$invitation->id}")->assertForbidden();

        // An invitation from another project isn't reachable through this one
        Sanctum::actingAs($this->owner);
        $other = Project::factory()->create(['owner_id' => $this->owner->id]);
        $this->deleteJson("/api/projects/{$other->id}/invitations/{$invitation->id}")->assertNotFound();
    }

    public function test_resending_replaces_the_link_and_cancelling_removes_it(): void
    {
        $old = $this->invite();
        $invitation = ProjectInvitation::sole();
        $invitation->forceFill(['expires_at' => now()->subDay()])->save();

        $this->postJson("/api/projects/{$this->project->id}/invitations/{$invitation->id}/resend")
            ->assertOk()
            ->assertJsonPath('invited.emailed', true)
            ->assertJsonPath('invitations.0.expired', false);
        Mail::assertSent(ProjectInvitationMail::class, 2);

        $this->getJson("/api/invitations/{$old}")->assertNotFound();

        $this->deleteJson("/api/projects/{$this->project->id}/invitations/{$invitation->id}")
            ->assertOk()
            ->assertJsonCount(0, 'invitations');
        $this->assertDatabaseCount('project_invitations', 0);
    }

    public function test_anyone_with_the_link_can_see_what_it_is_for(): void
    {
        $token = $this->invite();
        $this->app['auth']->forgetGuards();

        $this->getJson("/api/invitations/{$token}")
            ->assertOk()
            ->assertJson([
                'email' => 'new@example.com',
                'project' => ['name' => 'Launch'],
                'invited_by' => 'Olive Owner',
                'expired' => false,
                'has_account' => false,
            ]);

        $this->getJson('/api/invitations/not-a-real-token')->assertNotFound();
    }

    public function test_signing_up_with_the_invited_email_then_accepting_joins_the_project(): void
    {
        $token = $this->invite();
        $newcomer = User::factory()->create(['email' => 'new@example.com']);
        Sanctum::actingAs($newcomer);

        $this->getJson("/api/invitations/{$token}")->assertJsonPath('has_account', true);
        $this->postJson("/api/invitations/{$token}/accept")
            ->assertOk()
            ->assertJsonPath('project_id', $this->project->id);

        $this->assertTrue($this->project->hasMember($newcomer));
        $this->assertDatabaseCount('project_invitations', 0);
        $this->postJson("/api/invitations/{$token}/accept")->assertNotFound(); // used up
    }

    public function test_only_the_invited_email_can_accept_and_not_after_it_expires(): void
    {
        $token = $this->invite();

        Sanctum::actingAs(User::factory()->create(['email' => 'someone@else.com']));
        $this->postJson("/api/invitations/{$token}/accept")
            ->assertForbidden()
            ->assertJsonPath('message', "This invitation is for new@example.com, but you're logged in as someone@else.com.");

        Sanctum::actingAs(User::factory()->create(['email' => 'new@example.com']));
        $this->travel(ProjectInvitation::LIFETIME_DAYS + 1)->days();
        $this->postJson("/api/invitations/{$token}/accept")->assertStatus(410);
        $this->assertFalse($this->project->hasMember(User::firstWhere('email', 'new@example.com')));
    }

    public function test_accepting_needs_a_login(): void
    {
        $token = $this->invite();
        $this->app['auth']->forgetGuards();

        $this->postJson("/api/invitations/{$token}/accept")->assertUnauthorized();
    }

    public function test_deleting_the_project_deletes_its_invitations(): void
    {
        $this->invite();
        $this->deleteJson("/api/projects/{$this->project->id}")->assertNoContent();

        $this->assertDatabaseCount('project_invitations', 0);
    }
}
