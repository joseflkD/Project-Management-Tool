<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProjectMemberApiTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create();
        $this->project = Project::factory()->create(['owner_id' => $this->owner->id]);
        Sanctum::actingAs($this->owner);
    }

    private function url(?User $user = null): string
    {
        return "/api/projects/{$this->project->id}/members".($user ? "/{$user->id}" : '');
    }

    public function test_the_owner_adds_people_by_email(): void
    {
        $pat = User::factory()->create(['name' => 'Pat Lee', 'email' => 'pat@example.com']);

        $this->postJson($this->url(), ['email' => '  PAT@Example.com '])
            ->assertCreated()
            ->assertJsonCount(2, 'members')
            ->assertJsonFragment(['id' => $pat->id, 'name' => 'Pat Lee', 'email' => 'pat@example.com', 'role' => 'member']);

        // They can now see the project and be assigned its tasks
        Sanctum::actingAs($pat);
        $this->getJson("/api/projects/{$this->project->id}")->assertOk();
    }

    public function test_adding_explains_what_is_wrong(): void
    {
        $this->postJson($this->url(), ['email' => 'nobody@example.com'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'No Tasklane account uses this email. Ask them to sign up first, then add them.');

        $this->postJson($this->url(), ['email' => $this->owner->email])
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', "{$this->owner->name} is already on this project.");

        $this->postJson($this->url(), ['email' => 'not an email'])->assertJsonValidationErrors(['email']);
    }

    public function test_only_the_owner_can_add_people(): void
    {
        $member = User::factory()->create();
        $this->project->members()->attach($member, ['role' => 'member']);
        $other = User::factory()->create();
        Sanctum::actingAs($member);

        $this->postJson($this->url(), ['email' => $other->email])->assertForbidden();
    }

    public function test_the_owner_removes_people_and_their_tasks_become_unassigned(): void
    {
        $member = User::factory()->create();
        $this->project->members()->attach($member, ['role' => 'member']);
        $task = Task::factory()->for($this->project)->create(['assignee_id' => $member->id]);
        $elsewhere = Task::factory()->create(['assignee_id' => $member->id]); // another project: untouched

        $this->deleteJson($this->url($member))
            ->assertOk()
            ->assertJsonCount(1, 'members');

        $this->assertNull($task->fresh()->assignee_id);
        $this->assertSame($member->id, $elsewhere->fresh()->assignee_id);
        $this->assertFalse($this->project->hasMember($member));
    }

    public function test_members_can_leave_but_not_remove_others(): void
    {
        [$a, $b] = User::factory()->count(2)->create()->all();
        $this->project->members()->attach([$a->id => ['role' => 'member'], $b->id => ['role' => 'member']]);
        Sanctum::actingAs($a);

        $this->deleteJson($this->url($b))->assertForbidden();
        $this->deleteJson($this->url($a))->assertNoContent();
        $this->getJson("/api/projects/{$this->project->id}")->assertForbidden();
    }

    public function test_the_owner_cannot_be_removed(): void
    {
        $this->deleteJson($this->url($this->owner))->assertForbidden();

        Sanctum::actingAs(User::factory()->admin()->create());
        $this->deleteJson($this->url($this->owner))->assertForbidden();
    }

    public function test_removing_someone_not_on_the_project_is_a_404(): void
    {
        $this->deleteJson($this->url(User::factory()->create()))->assertNotFound();
    }
}
