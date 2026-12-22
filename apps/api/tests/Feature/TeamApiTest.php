<?php

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TeamApiTest extends TestCase
{
    use RefreshDatabase;

    private User $me;

    private User $pat;

    private Project $shared;

    private Project $patsOther;

    protected function setUp(): void
    {
        parent::setUp();

        $this->me = User::factory()->create(['name' => 'Me']);
        $this->pat = User::factory()->create(['name' => 'Pat']);
        $this->shared = Project::factory()->create(['owner_id' => $this->me->id, 'name' => 'Shared', 'key' => 'SH']);
        $this->shared->members()->attach($this->pat, ['role' => 'member']);
        $this->patsOther = Project::factory()->create(['owner_id' => $this->pat->id, 'name' => 'Pat only', 'key' => 'PO']);
        Sanctum::actingAs($this->me);
    }

    public function test_the_team_is_everyone_i_share_a_project_with(): void
    {
        User::factory()->create(['name' => 'Stranger']);

        $this->getJson('/api/team')
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonPath('0.name', 'Me')
            ->assertJsonPath('0.is_me', true)
            ->assertJsonPath('1.name', 'Pat')
            ->assertJsonPath('1.is_me', false)
            // Only the projects we share, not Pat's other one
            ->assertJsonPath('1.projects', [['id' => $this->shared->id, 'name' => 'Shared', 'key' => 'SH', 'color' => $this->shared->color, 'role' => 'member']]);
    }

    public function test_workload_counts_only_cover_shared_projects(): void
    {
        $task = fn (array $attrs, ?TaskStatus $status = null) => ($status ? Task::factory()->status($status) : Task::factory())
            ->for($this->shared)->create(['assignee_id' => $this->pat->id, ...$attrs]);

        $task(['due_date' => today()->addDay()]);
        $task(['due_date' => today()->subDay()]);
        $task([], TaskStatus::Done);
        $old = $task([], TaskStatus::Done);
        $old->forceFill(['completed_at' => now()->subDays(30)])->saveQuietly();
        // Pat's work in a project I'm not on doesn't count
        Task::factory()->for($this->patsOther)->create(['assignee_id' => $this->pat->id, 'due_date' => today()->subDay()]);

        $pat = collect($this->getJson('/api/team')->json())->firstWhere('name', 'Pat');

        $this->assertSame([2, 1, 1], [$pat['open_tasks'], $pat['overdue_tasks'], $pat['done_recently']]);
    }

    public function test_a_teammates_open_tasks_in_shared_projects(): void
    {
        Task::factory()->for($this->shared)->create(['assignee_id' => $this->pat->id, 'title' => 'Later', 'due_date' => today()->addDays(5)]);
        Task::factory()->for($this->shared)->create(['assignee_id' => $this->pat->id, 'title' => 'Soon', 'due_date' => today()]);
        Task::factory()->for($this->shared)->status(TaskStatus::Done)->create(['assignee_id' => $this->pat->id, 'title' => 'Done']);
        Task::factory()->for($this->patsOther)->create(['assignee_id' => $this->pat->id, 'title' => 'Hidden']);

        $this->getJson("/api/team/{$this->pat->id}/tasks")
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonPath('0.title', 'Soon')
            ->assertJsonPath('1.title', 'Later');
    }

    public function test_strangers_tasks_are_not_found(): void
    {
        $stranger = User::factory()->create();

        $this->getJson("/api/team/{$stranger->id}/tasks")->assertNotFound();
        $this->getJson('/api/team/999999/tasks')->assertNotFound();
    }

    public function test_team_needs_a_login(): void
    {
        $this->app['auth']->forgetGuards();

        $this->getJson('/api/team')->assertUnauthorized();
    }
}
