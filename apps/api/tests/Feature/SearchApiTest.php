<?php

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SearchApiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->project = Project::factory()->create(['owner_id' => $this->user->id, 'name' => 'Tasklane Web', 'key' => 'TL']);
        Sanctum::actingAs($this->user);
    }

    public function test_finds_tasks_by_title_ignoring_case(): void
    {
        Task::factory()->for($this->project)->create(['title' => 'Fix the Login redirect']);
        Task::factory()->for($this->project)->create(['title' => 'Unrelated']);

        $this->getJson('/api/search?q=login')
            ->assertOk()
            ->assertJsonCount(1, 'tasks')
            ->assertJsonPath('tasks.0.title', 'Fix the Login redirect')
            ->assertJsonPath('tasks.0.project.name', 'Tasklane Web')
            ->assertJsonStructure(['tasks' => [['id', 'code', 'title', 'status', 'status_label', 'project' => ['id', 'name']]]]);
    }

    public function test_finds_a_task_by_its_code(): void
    {
        $tasks = Task::factory()->for($this->project)->count(3)->create(['title' => 'Something']);
        $target = $tasks[1];

        foreach ([$target->code, strtolower($target->code), 'tl '.$target->number] as $q) {
            $this->getJson('/api/search?q='.urlencode($q))
                ->assertOk()
                ->assertJsonCount(1, 'tasks')
                ->assertJsonPath('tasks.0.id', $target->id);
        }
    }

    public function test_finds_projects_by_name_or_key(): void
    {
        Project::factory()->create(['owner_id' => $this->user->id, 'name' => 'Mobile App', 'key' => 'MOB']);

        $this->getJson('/api/search?q=mobile')->assertJsonPath('projects.0.key', 'MOB');
        $this->getJson('/api/search?q=tl')->assertJsonPath('projects.0.name', 'Tasklane Web');
    }

    public function test_never_shows_other_peoples_projects_or_tasks(): void
    {
        $other = Project::factory()->create(['name' => 'Secret Plans', 'key' => 'SEC']);
        $secret = Task::factory()->for($other)->create(['title' => 'Secret launch']);

        $this->getJson('/api/search?q=secret')
            ->assertOk()
            ->assertExactJson(['tasks' => [], 'projects' => []]);
        $this->getJson('/api/search?q='.$secret->code)->assertJsonCount(0, 'tasks');
    }

    public function test_open_tasks_come_before_done_ones(): void
    {
        Task::factory()->for($this->project)->status(TaskStatus::Done)->create(['title' => 'Report A', 'updated_at' => now()]);
        Task::factory()->for($this->project)->status(TaskStatus::Todo)->create(['title' => 'Report B', 'updated_at' => now()->subWeek()]);

        $this->getJson('/api/search?q=report')->assertJsonPath('tasks.0.title', 'Report B');
    }

    public function test_like_wildcards_in_the_query_are_taken_literally(): void
    {
        Task::factory()->for($this->project)->create(['title' => 'Reach 100% coverage']);
        Task::factory()->for($this->project)->create(['title' => 'Other task']);

        $this->getJson('/api/search?q=%25')->assertJsonCount(1, 'tasks');
        $this->getJson('/api/search?q=_')->assertJsonCount(0, 'tasks');
    }

    public function test_needs_a_query_and_a_login(): void
    {
        $this->getJson('/api/search')->assertUnprocessable();
        $this->getJson('/api/search?q='.str_repeat('a', 101))->assertUnprocessable();

        $this->app['auth']->forgetGuards();
        $this->withHeaders(['Authorization' => ''])->getJson('/api/search?q=x')->assertUnauthorized();
    }
}
