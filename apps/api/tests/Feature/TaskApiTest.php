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
}
