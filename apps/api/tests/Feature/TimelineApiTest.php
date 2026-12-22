<?php

namespace Tests\Feature;

use App\Enums\ProjectStatus;
use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TimelineApiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        Sanctum::actingAs($this->user);
    }

    public function test_it_requires_a_login(): void
    {
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/timeline')->assertUnauthorized();
    }

    public function test_it_lists_open_tasks_of_everyone_in_my_projects_by_due_date(): void
    {
        $project = Project::factory()->create(['owner_id' => $this->user->id, 'color' => 'coral']);
        $undated = Task::factory()->for($project)->status(TaskStatus::Todo)->create(['due_date' => null]);
        $later = Task::factory()->for($project)->status(TaskStatus::Todo)->create(['due_date' => today()->addDays(5)]);
        $late = Task::factory()->for($project)->status(TaskStatus::Review)->create(['due_date' => today()->subDays(3), 'assignee_id' => User::factory()]);
        Task::factory()->for($project)->status(TaskStatus::Done)->create(['due_date' => today()]);
        Task::factory()->status(TaskStatus::Todo)->create(['due_date' => today()]); // someone else's project

        $response = $this->getJson('/api/timeline')->assertOk()
            ->assertJsonCount(1, 'projects')
            ->assertJsonPath('projects.0.color', 'coral')
            ->assertJsonPath('projects.0.open', 3)
            ->assertJsonPath('tasks.0.project.color', 'coral');

        $this->assertSame([$late->id, $later->id, $undated->id], array_column($response->json('tasks'), 'id'));
    }

    public function test_it_leaves_out_finished_and_archived_projects(): void
    {
        foreach (ProjectStatus::cases() as $status) {
            $project = Project::factory()->create(['owner_id' => $this->user->id, 'name' => $status->value, 'status' => $status]);
            Task::factory()->for($project)->status(TaskStatus::Todo)->create();
        }

        $response = $this->getJson('/api/timeline')->assertOk()->assertJsonCount(2, 'tasks');
        $this->assertSame(['active', 'on_hold'], array_column($response->json('projects'), 'name'));
    }
}
