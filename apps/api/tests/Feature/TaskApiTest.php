<?php

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TaskApiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->project = Project::factory()->create(['owner_id' => $this->user->id, 'key' => 'TL']);
        Sanctum::actingAs($this->user);
    }

    private function myTask(array $attributes = [], ?TaskStatus $status = null): Task
    {
        $factory = Task::factory()->for($this->project);

        return ($status ? $factory->status($status) : $factory)->create(['assignee_id' => $this->user->id, ...$attributes]);
    }

    public function test_open_tasks_come_soonest_due_first_with_undated_last(): void
    {
        $undated = $this->myTask(['due_date' => null, 'title' => 'Undated']);
        $later = $this->myTask(['due_date' => today()->addDays(5), 'title' => 'Later']);
        $overdue = $this->myTask(['due_date' => today()->subDay(), 'title' => 'Overdue']);
        $this->myTask(['due_date' => today()], TaskStatus::Done);

        $response = $this->getJson('/api/tasks/my')->assertOk();

        $this->assertSame(['Overdue', 'Later', 'Undated'], array_column($response->json(), 'title'));
        $response->assertJsonPath('0.due_on', today()->subDay()->toDateString())
            ->assertJsonPath('0.status_label', 'To do')
            ->assertJsonPath('2.due_on', null);
    }

    public function test_done_tasks_come_most_recently_completed_first(): void
    {
        $this->myTask(['title' => 'Open']);
        $old = $this->myTask(['title' => 'Old'], TaskStatus::Done);
        $old->forceFill(['completed_at' => now()->subDays(3)])->saveQuietly();
        $this->myTask(['title' => 'Recent'], TaskStatus::Done);

        $this->getJson('/api/tasks/my?status=done')
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonPath('0.title', 'Recent')
            ->assertJsonPath('1.title', 'Old');

        $this->getJson('/api/tasks/my?status=nope')->assertUnprocessable();
    }

    public function test_only_my_tasks_in_my_projects_are_listed(): void
    {
        $this->myTask(['title' => 'Mine']);
        Task::factory()->for($this->project)->create(['assignee_id' => User::factory()->create()->id]);
        // Assigned to me in a project I've since left: hidden
        Task::factory()->for(Project::factory())->create(['assignee_id' => $this->user->id]);

        $this->getJson('/api/tasks/my')->assertJsonCount(1)->assertJsonPath('0.title', 'Mine');
    }

    public function test_a_date_range_lists_open_and_done_tasks_due_in_it(): void
    {
        $this->myTask(['due_date' => '2027-03-01', 'title' => 'First']);
        $this->myTask(['due_date' => '2027-03-31', 'title' => 'Last'], TaskStatus::Done);
        $this->myTask(['due_date' => '2027-02-28', 'title' => 'Before']);
        $this->myTask(['due_date' => '2027-04-01', 'title' => 'After']);
        $this->myTask(['due_date' => null, 'title' => 'Undated']);
        Task::factory()->for($this->project)->create(['due_date' => '2027-03-10', 'assignee_id' => User::factory()->create()->id]);

        $response = $this->getJson('/api/tasks/my?from=2027-03-01&to=2027-03-31')->assertOk();
        $this->assertSame(['First', 'Last'], array_column($response->json(), 'title'));
        $response->assertJsonPath('1.status', 'done');

        $this->getJson('/api/tasks/my?from=2027-03-01')->assertUnprocessable();
        $this->getJson('/api/tasks/my?from=2027-03-31&to=2027-03-01')->assertUnprocessable();
        $this->getJson('/api/tasks/my?from=2027-03-01&to=2027-06-01')->assertUnprocessable();
        $this->getJson('/api/tasks/my?from=March&to=2027-03-31')->assertUnprocessable();
    }

    public function test_counts(): void
    {
        $this->myTask(['due_date' => today()->subDays(2)]);
        $this->myTask(['due_date' => today()]);
        $this->myTask(['due_date' => null], TaskStatus::InProgress);
        $this->myTask(['due_date' => today()->subDays(2)], TaskStatus::Done);

        $this->getJson('/api/tasks/my/counts')->assertExactJson(['open' => 3, 'overdue' => 1, 'done' => 1]);
    }

    public function test_members_can_change_status_and_priority(): void
    {
        $teammate = User::factory()->create();
        $this->project->members()->attach($teammate, ['role' => 'member']);
        $task = $this->myTask();
        Sanctum::actingAs($teammate);

        $this->patchJson("/api/tasks/{$task->id}", ['status' => 'done', 'priority' => 'urgent'])
            ->assertOk()
            ->assertJsonPath('status', 'done')
            ->assertJsonPath('priority', 'urgent')
            ->assertJsonPath('code', 'TL-'.$task->number);
        $this->assertNotNull($task->fresh()->completed_at);

        $this->patchJson("/api/tasks/{$task->id}", ['status' => 'todo'])->assertJsonPath('completed_at', null);
        $this->patchJson("/api/tasks/{$task->id}", ['status' => 'finished'])->assertUnprocessable()->assertJsonValidationErrors(['status']);
    }

    public function test_outsiders_cannot_change_a_task(): void
    {
        $task = $this->myTask();
        Sanctum::actingAs(User::factory()->create());

        $this->patchJson("/api/tasks/{$task->id}", ['status' => 'done'])->assertForbidden();
        $this->assertSame(TaskStatus::Todo, $task->fresh()->status);
    }

    public function test_task_routes_need_a_login(): void
    {
        $this->app['auth']->forgetGuards();
        $task = $this->myTask();

        $this->getJson('/api/tasks/my/counts')->assertUnauthorized();
        $this->patchJson("/api/tasks/{$task->id}", ['status' => 'done'])->assertUnauthorized();
    }

    private function member(): User
    {
        $member = User::factory()->create();
        $this->project->members()->attach($member, ['role' => 'member']);

        return $member;
    }

    public function test_members_can_create_tasks_at_the_bottom_of_a_column(): void
    {
        $member = $this->member();
        Task::factory()->for($this->project)->create(['position' => 4]);
        Sanctum::actingAs($member);

        $this->postJson("/api/projects/{$this->project->id}/tasks", [
            'title' => '  Write release notes  ',
            'description' => 'For v2.5',
            'type' => 'feature',
            'priority' => 'high',
            'assignee_id' => $this->user->id,
            'due_date' => '2027-01-20',
            'story_points' => 3,
        ])
            ->assertCreated()
            ->assertJsonPath('title', 'Write release notes')
            ->assertJsonPath('code', 'TL-2')
            ->assertJsonPath('status', 'todo')
            ->assertJsonPath('position', 5)
            ->assertJsonPath('type', 'feature')
            ->assertJsonPath('assignee.id', $this->user->id)
            ->assertJsonPath('reporter.id', $member->id)
            ->assertJsonPath('due_on', '2027-01-20')
            ->assertJsonPath('can', ['update' => true, 'delete' => true]);
    }

    public function test_creating_validates_the_fields(): void
    {
        $outsider = User::factory()->create();

        $this->postJson("/api/projects/{$this->project->id}/tasks", [
            'title' => '   ',
            'type' => 'epic',
            'story_points' => 500,
            'assignee_id' => $outsider->id,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['title', 'type', 'story_points', 'assignee_id'])
            ->assertJsonPath('errors.assignee_id.0', 'The assignee must be a member of this project who can change its tasks.');
    }

    public function test_outsiders_cannot_add_or_see_tasks(): void
    {
        $task = $this->myTask();
        Sanctum::actingAs(User::factory()->create());

        $this->postJson("/api/projects/{$this->project->id}/tasks", ['title' => 'Sneaky'])->assertForbidden();
        $this->getJson("/api/tasks/{$task->id}")->assertForbidden();
        $this->deleteJson("/api/tasks/{$task->id}")->assertForbidden();
    }

    public function test_a_task_can_be_viewed_and_edited(): void
    {
        $member = $this->member();
        $task = $this->myTask(['title' => 'Old', 'description' => 'Old text']);

        $this->getJson("/api/tasks/{$task->id}")
            ->assertOk()
            ->assertJsonPath('description', 'Old text')
            ->assertJsonPath('can.update', true);

        $this->patchJson("/api/tasks/{$task->id}", [
            'title' => 'New',
            'description' => '',
            'assignee_id' => $member->id,
            'due_date' => null,
        ])
            ->assertOk()
            ->assertJsonPath('title', 'New')
            ->assertJsonPath('description', null)
            ->assertJsonPath('assignee.id', $member->id)
            ->assertJsonPath('due_on', null);

        $this->patchJson("/api/tasks/{$task->id}", ['title' => ''])->assertJsonValidationErrors(['title']);
    }

    public function test_changing_status_moves_the_task_to_the_bottom_of_the_new_column(): void
    {
        Task::factory()->for($this->project)->status(TaskStatus::Review)->create(['position' => 7]);
        $task = $this->myTask(['position' => 0]);

        $this->patchJson("/api/tasks/{$task->id}", ['status' => 'review'])->assertJsonPath('position', 8);
    }

    public function test_only_the_reporter_or_project_owner_can_delete(): void
    {
        $reporter = $this->member();
        $other = $this->member();
        $task = Task::factory()->for($this->project)->create(['reporter_id' => $reporter->id]);

        Sanctum::actingAs($other);
        $this->getJson("/api/tasks/{$task->id}")->assertJsonPath('can.delete', false);
        $this->deleteJson("/api/tasks/{$task->id}")->assertForbidden();

        Sanctum::actingAs($reporter);
        $this->deleteJson("/api/tasks/{$task->id}")->assertNoContent();

        $second = Task::factory()->for($this->project)->create(['reporter_id' => $reporter->id]);
        Sanctum::actingAs($this->user); // the project owner
        $this->deleteJson("/api/tasks/{$second->id}")->assertNoContent();
        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_moving_a_task_reorders_the_column(): void
    {
        [$a, $b, $c] = collect(['A', 'B', 'C'])
            ->map(fn ($t, $i) => Task::factory()->for($this->project)->status(TaskStatus::InProgress)->create(['title' => $t, 'position' => $i]))
            ->all();
        $moved = $this->myTask(['title' => 'Moved']);

        // Into "in progress", second place
        $this->postJson("/api/tasks/{$moved->id}/move", ['status' => 'in_progress', 'position' => 1])
            ->assertOk()
            ->assertJsonPath('status', 'in_progress')
            ->assertJsonPath('position', 1);

        $order = fn () => Task::where('status', TaskStatus::InProgress)->orderBy('position')->pluck('title')->all();
        $this->assertSame(['A', 'Moved', 'B', 'C'], $order());

        // Within the column, to the end (positions past the end are clamped)
        $this->postJson("/api/tasks/{$a->id}/move", ['status' => 'in_progress', 'position' => 99])->assertJsonPath('position', 3);
        $this->assertSame(['Moved', 'B', 'C', 'A'], $order());

        // Into done: completed_at is stamped
        $this->postJson("/api/tasks/{$b->id}/move", ['status' => 'done', 'position' => 0]);
        $this->assertNotNull($b->fresh()->completed_at);
        $this->assertSame(['Moved', 'C', 'A'], $order());

        $this->postJson("/api/tasks/{$c->id}/move", ['status' => 'nope', 'position' => -1])
            ->assertJsonValidationErrors(['status', 'position']);
    }

    public function test_lists_say_which_tasks_the_user_may_delete(): void
    {
        $other = User::factory()->create();
        $this->project->members()->attach($other, ['role' => 'member']);
        $mine = Task::factory()->for($this->project)->create(['reporter_id' => $this->user->id, 'assignee_id' => $this->user->id]);
        $theirs = Task::factory()->for($this->project)->create(['reporter_id' => $other->id, 'assignee_id' => $other->id]);

        // The owner may delete anything in their project
        $this->getJson("/api/projects/{$this->project->id}/tasks")
            ->assertOk()
            ->assertJsonPath('0.can', ['update' => true, 'delete' => true])
            ->assertJsonPath('1.can', ['update' => true, 'delete' => true]);

        // Anyone else, only what they reported
        Sanctum::actingAs($other);
        $board = collect($this->getJson("/api/projects/{$this->project->id}/tasks")->assertOk()->json())->keyBy('id');
        $this->assertFalse($board[$mine->id]['can']['delete']);
        $this->assertTrue($board[$theirs->id]['can']['delete']);
        $this->getJson('/api/tasks/my')->assertOk()->assertJsonPath('0.can.delete', true);
    }

    public function test_a_new_task_is_yours_when_you_are_alone_on_the_project(): void
    {
        $url = "/api/projects/{$this->project->id}/tasks";

        $this->postJson($url, ['title' => 'Mine by default'])
            ->assertCreated()
            ->assertJsonPath('assignee.id', $this->user->id);

        // Choosing "unassigned" is respected
        $this->postJson($url, ['title' => 'Nobody yet', 'assignee_id' => null])
            ->assertCreated()
            ->assertJsonPath('assignee', null);

        // With someone else on it, nobody is assumed
        $this->project->members()->attach(User::factory()->create());
        $this->postJson($url, ['title' => 'Up for grabs'])
            ->assertCreated()
            ->assertJsonPath('assignee', null);
    }
}
