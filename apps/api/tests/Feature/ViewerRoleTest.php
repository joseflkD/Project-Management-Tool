<?php

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Models\Label;
use App\Models\Project;
use App\Models\ProjectInvitation;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ViewerRoleTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $viewer;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::factory()->create();
        $this->viewer = User::factory()->create();
        $this->project = Project::factory()->create(['owner_id' => $this->owner->id]);
        $this->project->members()->attach($this->viewer, ['role' => 'viewer']);
    }

    public function test_viewers_see_everything_and_change_nothing(): void
    {
        // They added this one while they were a member
        $task = Task::factory()->create(['project_id' => $this->project->id, 'reporter_id' => $this->viewer->id]);
        Task::factory()->create(['project_id' => $this->project->id]);
        $label = Label::create(['project_id' => $this->project->id, 'name' => 'Design', 'color' => 'gray']);
        $item = $task->checklistItems()->create(['body' => 'Step', 'position' => 0]);
        $comment = $task->comments()->create(['body' => 'Hi', 'user_id' => $this->viewer->id]);
        Sanctum::actingAs($this->viewer);
        $p = "/api/projects/{$this->project->id}";
        $t = "/api/tasks/{$task->id}";

        $this->getJson($p)->assertOk()->assertJsonPath('can.contribute', false)->assertJsonPath('can.update', false);
        $this->getJson("$p/tasks")->assertOk()->assertJsonPath('0.can', ['update' => false, 'delete' => false])->assertJsonPath('1.can', ['update' => false, 'delete' => false]);
        $this->getJson('/api/timeline')->assertOk()->assertJsonPath('projects.0.can.contribute', false)->assertJsonPath('tasks.0.can.update', false);
        $this->getJson($t)->assertOk()->assertJsonPath('can', ['update' => false, 'delete' => false]);
        $this->getJson("$t/comments")->assertOk()->assertJsonPath('0.can.update', false)->assertJsonPath('0.can.delete', false);
        $this->getJson("$p/labels")->assertOk();
        $this->getJson("$p/activity")->assertOk();

        $this->postJson("$p/tasks", ['title' => 'T'])->assertForbidden();
        $this->patchJson($t, ['title' => 'T'])->assertForbidden();
        $this->postJson("$t/move", ['status' => 'done', 'position' => 0])->assertForbidden();
        $this->deleteJson($t)->assertForbidden();
        $this->postJson("$t/comments", ['body' => 'Hi'])->assertForbidden();
        $this->patchJson("/api/comments/{$comment->id}", ['body' => 'Hi'])->assertForbidden();
        $this->deleteJson("/api/comments/{$comment->id}")->assertForbidden();
        $this->postJson("$t/checklist", ['body' => 'S'])->assertForbidden();
        $this->patchJson("/api/checklist-items/{$item->id}", ['done' => true])->assertForbidden();
        $this->deleteJson("/api/checklist-items/{$item->id}")->assertForbidden();
        $this->putJson("$t/checklist/order", ['ids' => [$item->id]])->assertForbidden();
        $this->postJson("$t/attachments", ['file' => UploadedFile::fake()->create('a.pdf', 5, 'application/pdf')])->assertForbidden();
        $this->postJson("$p/labels", ['name' => 'X', 'color' => 'gray'])->assertForbidden();
        $this->patchJson("/api/labels/{$label->id}", ['name' => 'X'])->assertForbidden();
        $this->patchJson("$p/members/{$this->viewer->id}", ['role' => 'member'])->assertForbidden();
    }

    public function test_lists_say_who_can_change_and_delete_each_task(): void
    {
        $member = User::factory()->create();
        $this->project->members()->attach($member, ['role' => 'member']);
        Task::factory()->create(['project_id' => $this->project->id, 'reporter_id' => $this->owner->id]);

        Sanctum::actingAs($member);
        $this->getJson("/api/projects/{$this->project->id}/tasks")->assertJsonPath('0.can', ['update' => true, 'delete' => false]);
        Sanctum::actingAs($this->owner);
        $this->getJson("/api/projects/{$this->project->id}/tasks")->assertJsonPath('0.can', ['update' => true, 'delete' => true]);
    }

    public function test_viewers_cannot_be_given_tasks(): void
    {
        Sanctum::actingAs($this->owner);
        $this->postJson("/api/projects/{$this->project->id}/tasks", ['title' => 'T', 'assignee_id' => $this->viewer->id])->assertJsonValidationErrors('assignee_id');
    }

    public function test_the_owner_changes_roles(): void
    {
        $member = User::factory()->create();
        $this->project->members()->attach($member, ['role' => 'member']);
        $open = Task::factory()->create(['project_id' => $this->project->id, 'assignee_id' => $member->id, 'status' => TaskStatus::Todo]);
        $done = Task::factory()->create(['project_id' => $this->project->id, 'assignee_id' => $member->id, 'status' => TaskStatus::Done]);
        $url = "/api/projects/{$this->project->id}/members";

        Sanctum::actingAs($this->owner);
        $this->patchJson("$url/{$member->id}", ['role' => 'viewer'])->assertOk()->assertJsonPath('unassigned', 1);
        $this->assertSame('viewer', $this->project->fresh()->roleOf($member));
        $this->assertNull($open->fresh()->assignee_id);
        $this->assertSame($member->id, $done->fresh()->assignee_id);
        $this->assertDatabaseHas('activities', ['type' => 'member.role_changed']);
        $this->assertDatabaseHas('access_changes', ['user_id' => $member->id, 'type' => 'project_role_changed']);

        $this->patchJson("$url/{$this->owner->id}", ['role' => 'viewer'])->assertJsonValidationErrors('role');
        $this->patchJson("$url/{$member->id}", ['role' => 'owner'])->assertJsonValidationErrors('role');
        $this->patchJson($url.'/'.User::factory()->create()->id, ['role' => 'viewer'])->assertNotFound();
    }

    public function test_adding_and_inviting_viewers(): void
    {
        Mail::fake();
        $url = "/api/projects/{$this->project->id}/members";
        $new = User::factory()->create();
        Sanctum::actingAs($this->owner);
        $this->postJson($url, ['email' => $new->email, 'role' => 'viewer'])->assertCreated();
        $this->assertSame('viewer', $this->project->fresh()->roleOf($new));
        $this->postJson($url, ['email' => 'x@example.com', 'role' => 'owner'])->assertJsonValidationErrors('role');
        $this->postJson($url, ['email' => 'later@example.com', 'role' => 'viewer'])->assertCreated()->assertJsonPath('invitations.0.role', 'viewer');

        $later = User::factory()->create(['email' => 'later@example.com']);
        $token = basename(ProjectInvitation::sole()->url());
        Sanctum::actingAs($later);
        $this->postJson("/api/invitations/$token/accept")->assertOk();
        $this->assertSame('viewer', $this->project->fresh()->roleOf($later));

        $gone = User::factory()->create();
        $gone->forceFill(['deactivated_at' => now()])->save();
        Sanctum::actingAs($this->owner);
        $this->postJson($url, ['email' => $gone->email])->assertJsonValidationErrors('email');
    }

    public function test_an_admin_manages_members_of_any_project(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        $url = "/api/projects/{$this->project->id}/members";
        $this->patchJson("$url/{$this->viewer->id}", ['role' => 'member'])->assertOk();
        $this->deleteJson("$url/{$this->viewer->id}")->assertOk();
        $this->postJson($url, ['email' => $this->viewer->email, 'role' => 'viewer'])->assertCreated();
        $this->assertDatabaseCount('access_changes', 3);
    }
}
