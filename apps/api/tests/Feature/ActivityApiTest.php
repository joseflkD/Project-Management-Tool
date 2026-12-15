<?php

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Models\Activity;
use App\Models\Project;
use App\Models\ProjectInvitation;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ActivityApiTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create(['name' => 'Olivia Owner']);
        $this->project = Project::factory()->create(['owner_id' => $this->owner->id, 'key' => 'TL', 'name' => 'Tasklane Web']);
        Sanctum::actingAs($this->owner);
    }

    /**
     * The project's entries, oldest first, to read them in the order they happened.
     *
     * @return list<array<string, mixed>>
     */
    private function entries(?Project $project = null): array
    {
        $project ??= $this->project;

        return array_reverse($this->getJson("/api/projects/{$project->id}/activity")->assertOk()->json('data'));
    }

    public function test_a_task_s_life_is_logged_with_who_did_it(): void
    {
        $sam = User::factory()->create(['name' => 'Sam Rivera']);
        $this->project->members()->attach($sam, ['role' => 'member']);

        $id = $this->postJson("/api/projects/{$this->project->id}/tasks", ['title' => 'Write the docs', 'type' => 'task', 'priority' => 'low'])
            ->assertCreated()->json('id');
        $this->patchJson("/api/tasks/{$id}", ['assignee_id' => $sam->id])->assertOk();
        $this->patchJson("/api/tasks/{$id}", ['status' => 'in_progress'])->assertOk();
        $this->patchJson("/api/tasks/{$id}", ['title' => 'Write the API docs', 'priority' => 'high'])->assertOk();
        $this->patchJson("/api/tasks/{$id}", ['assignee_id' => null])->assertOk();
        $this->deleteJson("/api/tasks/{$id}")->assertNoContent();

        $entries = $this->entries();
        $this->assertSame(
            ['task.created', 'task.assigned', 'task.status_changed', 'task.updated', 'task.assigned', 'task.deleted'],
            array_column($entries, 'type'),
        );

        [$created, $assigned, $moved, $updated, $unassigned, $deleted] = $entries;

        $this->assertSame(['id' => $this->owner->id, 'name' => 'Olivia Owner'], $created['user']);
        $this->assertSame(['id' => $this->project->id, 'name' => 'Tasklane Web', 'key' => 'TL'], $created['project']);
        $this->assertSame('Write the docs', $created['task']['title']);
        $this->assertSame(['id' => $sam->id, 'name' => 'Sam Rivera'], $assigned['details']['assignee']);
        $this->assertSame(['from' => 'todo', 'to' => 'in_progress', 'from_label' => 'To do', 'to_label' => 'In progress'], $moved['details']);
        $this->assertEqualsCanonicalizing(['title', 'priority'], $updated['details']['fields']);
        $this->assertSame('Write the API docs', $updated['task']['title']);
        $this->assertNull($unassigned['details']['assignee']);

        // Once the task is gone, entries keep its name but no longer link to it
        $this->assertNull($deleted['task']['id']);
        $this->assertSame($created['task']['code'], $deleted['task']['code']);
        $this->assertNull($this->entries()[0]['task']['id']);
    }

    public function test_saving_without_changes_logs_nothing(): void
    {
        $task = Task::factory()->for($this->project)->create(['title' => 'Same']);

        $this->patchJson("/api/tasks/{$task->id}", ['title' => 'Same'])->assertOk();

        $this->assertSame(0, Activity::count());
    }

    public function test_dragging_logs_column_changes_but_not_reordering(): void
    {
        $task = Task::factory()->for($this->project)->status(TaskStatus::Todo)->create();
        Task::factory()->for($this->project)->status(TaskStatus::Todo)->create();

        $this->postJson("/api/tasks/{$task->id}/move", ['status' => 'todo', 'position' => 1])->assertOk();
        $this->assertSame(0, Activity::count());

        $this->postJson("/api/tasks/{$task->id}/move", ['status' => 'done', 'position' => 0])->assertOk();
        $entries = $this->entries();
        $this->assertCount(1, $entries);
        $this->assertSame('task.status_changed', $entries[0]['type']);
        $this->assertSame('Done', $entries[0]['details']['to_label']);
    }

    public function test_project_changes_are_logged(): void
    {
        $id = $this->postJson('/api/projects', ['name' => 'Mobile App'])->assertCreated()->json('id');
        $this->patchJson("/api/projects/{$id}", ['status' => 'completed', 'name' => 'Mobile App v1'])->assertOk();

        [$created, $updated] = $this->entries(Project::find($id));

        $this->assertSame('project.created', $created['type']);
        $this->assertSame('project.updated', $updated['type']);
        $this->assertEqualsCanonicalizing(['status', 'name'], $updated['details']['fields']);
        $this->assertSame('Completed', $updated['details']['status']['to_label']);
        $this->assertSame('Active', $updated['details']['status']['from_label']);
    }

    public function test_people_joining_and_leaving_are_logged(): void
    {
        $sam = User::factory()->create(['name' => 'Sam Rivera', 'email' => 'sam@example.com']);
        $kim = User::factory()->create(['name' => 'Kim Lee', 'email' => 'kim@example.com']);

        $this->postJson("/api/projects/{$this->project->id}/members", ['email' => 'sam@example.com'])->assertCreated();
        $this->deleteJson("/api/projects/{$this->project->id}/members/{$sam->id}")->assertOk();

        $invitation = new ProjectInvitation(['project_id' => $this->project->id, 'email' => 'kim@example.com', 'invited_by_id' => $this->owner->id]);
        $token = $invitation->refreshToken()->token;
        $invitation->save();
        Sanctum::actingAs($kim);
        $this->postJson("/api/invitations/{$token}/accept")->assertOk();
        $this->deleteJson("/api/projects/{$this->project->id}/members/{$kim->id}")->assertNoContent();

        $types = Activity::orderBy('id')->get()->map(fn (Activity $a) => [$a->type, $a->user?->name, $a->properties['member']['name'] ?? null])->all();
        $this->assertSame([
            ['member.added', 'Olivia Owner', 'Sam Rivera'],
            ['member.removed', 'Olivia Owner', 'Sam Rivera'],
            ['member.joined', 'Kim Lee', null],
            ['member.left', 'Kim Lee', null],
        ], $types);
    }

    public function test_feeds_only_show_projects_the_user_is_on(): void
    {
        $other = Project::factory()->create(['owner_id' => User::factory()->create()->id]);
        Activity::record($this->owner, $this->project, 'project.created');
        Activity::record($other->owner, $other, 'project.created');

        $this->getJson('/api/dashboard/activity')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.project.id', $this->project->id);

        $this->getJson("/api/projects/{$other->id}/activity")->assertForbidden();
    }

    public function test_the_dashboard_shows_the_latest_twelve(): void
    {
        foreach (range(1, 14) as $i) {
            Activity::record($this->owner, $this->project, 'project.updated', properties: ['fields' => ["field{$i}"]]);
        }

        $feed = $this->getJson('/api/dashboard/activity')->assertOk()->json();

        $this->assertCount(12, $feed);
        $this->assertSame(['field14'], $feed[0]['details']['fields']);
    }

    public function test_a_project_s_feed_comes_in_pages(): void
    {
        foreach (range(1, 30) as $i) {
            Activity::record($this->owner, $this->project, 'project.updated', properties: ['fields' => ["field{$i}"]]);
        }

        $first = $this->getJson("/api/projects/{$this->project->id}/activity")->assertOk();
        $first->assertJsonCount(25, 'data')->assertJsonPath('has_more', true);
        $this->assertSame(['field30'], $first->json('data.0.details.fields'));

        $last = $first->json('data.24.id');
        $second = $this->getJson("/api/projects/{$this->project->id}/activity?before={$last}")->assertOk();
        $second->assertJsonCount(5, 'data')->assertJsonPath('has_more', false);
        $this->assertSame(['field1'], $second->json('data.4.details.fields'));
    }

    public function test_entries_outlive_their_author_but_not_their_project(): void
    {
        $sam = User::factory()->create();
        $this->project->members()->attach($sam, ['role' => 'member']);
        Activity::record($sam, $this->project, 'member.joined');

        $sam->delete();
        $this->assertNull($this->entries()[0]['user']);

        $this->project->delete();
        $this->assertSame(0, Activity::count());
    }
}
