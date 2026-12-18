<?php

namespace Tests\Feature;

use App\Enums\ProjectStatus;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Enums\TaskType;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DashboardTest extends TestCase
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

    public function test_stats_count_only_the_users_projects(): void
    {
        Task::factory()->for($this->project)->status(TaskStatus::Todo)->count(2)->create(['type' => TaskType::Task]);
        Task::factory()->for($this->project)->status(TaskStatus::InProgress)->create(['type' => TaskType::Task]);
        Task::factory()->for($this->project)->status(TaskStatus::Done)->create(['type' => TaskType::Task]);

        // Someone else's project, which must not be counted.
        Task::factory()->count(5)->create();
        Project::factory()->create(['status' => ProjectStatus::Active]);

        $this->getJson('/api/dashboard/stats')
            ->assertOk()
            ->assertJson([
                'active_projects' => 1,
                'todo' => 2, 'in_progress' => 1, 'review' => 0, 'done' => 1,
                'todo_pct' => 50, 'prog_pct' => 25, 'rev_pct' => 0, 'done_pct' => 25,
            ]);
    }

    public function test_stats_count_open_and_critical_bugs(): void
    {
        Task::factory()->for($this->project)->bug()->create(['priority' => TaskPriority::Urgent]);
        Task::factory()->for($this->project)->bug()->create(['priority' => TaskPriority::Low]);
        Task::factory()->for($this->project)->bug()->status(TaskStatus::Done)->create(['priority' => TaskPriority::Urgent]);

        $this->getJson('/api/dashboard/stats')
            ->assertJson(['open_bugs' => 2, 'critical_bugs' => 1]);
    }

    public function test_velocity_compares_the_last_two_weeks_with_the_two_before(): void
    {
        $done = fn (int $points, int $daysAgo) => Task::factory()->for($this->project)
            ->status(TaskStatus::Done)->create(['story_points' => $points])
            ->forceFill(['completed_at' => now()->subDays($daysAgo)])->saveQuietly();

        $done(5, 1);
        $done(7, 10);   // this window: 12
        $done(8, 20);   // previous window: 8

        $this->getJson('/api/dashboard/stats')
            ->assertJson(['velocity' => 12, 'velocity_change' => 50]);
    }

    public function test_deadlines_list_the_next_three_open_tasks(): void
    {
        Task::factory()->for($this->project)->create(['title' => 'Later', 'due_date' => today()->addDays(9), 'priority' => TaskPriority::Low]);
        Task::factory()->for($this->project)->create(['title' => 'Soonest', 'due_date' => today()->addDay(), 'priority' => TaskPriority::Urgent]);
        Task::factory()->for($this->project)->create(['title' => 'Middle', 'due_date' => today()->addDays(3), 'priority' => TaskPriority::Medium]);
        Task::factory()->for($this->project)->create(['title' => 'Too late', 'due_date' => today()->addDays(30)]);
        Task::factory()->for($this->project)->create(['title' => 'Overdue', 'due_date' => today()->subDay()]);
        Task::factory()->for($this->project)->status(TaskStatus::Done)->create(['title' => 'Done', 'due_date' => today()]);

        $deadlines = $this->getJson('/api/dashboard/stats')->json('deadlines');

        $this->assertSame(['Soonest', 'Middle', 'Later'], array_column($deadlines, 'title'));
        $this->assertSame(['HIGH', 'red'], [$deadlines[0]['priority'], $deadlines[0]['color']]);
        $this->assertSame(today()->addDay()->format('M j, Y'), $deadlines[0]['date']);
        // Enough to link each one to its task
        $soonest = Task::where('title', 'Soonest')->first();
        $this->assertSame([$soonest->id, $soonest->code, $soonest->project_id], [$deadlines[0]['id'], $deadlines[0]['code'], $deadlines[0]['project_id']]);
    }

    public function test_my_tasks_are_the_users_open_assigned_tasks(): void
    {
        $mine = Task::factory()->for($this->project)->status(TaskStatus::InProgress)->create(['assignee_id' => $this->user->id]);
        Task::factory()->for($this->project)->status(TaskStatus::Done)->create(['assignee_id' => $this->user->id]);
        Task::factory()->for($this->project)->create(['assignee_id' => User::factory()->create()->id]);

        $this->getJson('/api/tasks/my')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $mine->id)
            ->assertJsonPath('0.code', 'TL-'.$mine->number)
            ->assertJsonPath('0.status', 'in_progress')
            ->assertJsonPath('0.assignee.name', $this->user->name)
            ->assertJsonPath('0.project.key', 'TL');
    }

    public function test_a_new_user_gets_empty_stats(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/dashboard/stats')
            ->assertOk()
            ->assertJson(['active_projects' => 0, 'todo' => 0, 'todo_pct' => 0, 'velocity' => 0, 'velocity_change' => null, 'deadlines' => []]);
        $this->getJson('/api/tasks/my')->assertOk()->assertExactJson([]);
    }
}
