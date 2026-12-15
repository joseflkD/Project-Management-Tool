<?php

namespace Tests\Feature;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ReportApiTest extends TestCase
{
    use RefreshDatabase;

    private User $me;

    private User $pat;

    private Project $mine;

    private Project $other;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2026, 6, 30)->setTime(12, 0));

        $this->me = User::factory()->create(['name' => 'Me']);
        $this->pat = User::factory()->create(['name' => 'Pat']);
        $this->mine = Project::factory()->create(['owner_id' => $this->me->id, 'name' => 'Mine', 'key' => 'MI']);
        $this->mine->members()->attach($this->pat, ['role' => 'member']);
        $this->other = Project::factory()->create(['owner_id' => $this->pat->id, 'name' => 'Not mine', 'key' => 'NM']);
        Sanctum::actingAs($this->me);
    }

    /** A done task created $took days before it was completed, $ago days ago. */
    private function done(Project $project, int $ago, float $took = 1, ?User $by = null): Task
    {
        $task = Task::factory()->for($project)->status(TaskStatus::Done)->create(['assignee_id' => $by?->id]);
        $task->forceFill([
            'completed_at' => now()->subDays($ago),
            'created_at' => now()->subDays($ago)->subMinutes((int) ($took * 1440)),
        ])->saveQuietly();

        return $task;
    }

    public function test_summary_compares_with_the_previous_period(): void
    {
        $this->done($this->mine, 0, 2);
        $this->done($this->mine, 6, 4);
        $this->done($this->mine, 8, 1);   // previous 7 days
        $this->done($this->mine, 20, 1);  // before that: not counted
        $this->done($this->other, 1, 1); // not my project
        Task::factory()->for($this->mine)->create(['due_date' => today()->subDay(), 'priority' => TaskPriority::Urgent]);
        Task::factory()->for($this->mine)->create(['due_date' => today(), 'assignee_id' => $this->pat->id, 'priority' => TaskPriority::Low]);

        $this->getJson('/api/reports?days=7')
            ->assertOk()
            ->assertJsonPath('from', '2026-06-24')
            ->assertJsonPath('to', '2026-06-30')
            ->assertJsonPath('summary.completed', 2)
            ->assertJsonPath('summary.completed_prev', 1)
            ->assertJsonPath('summary.open', 2)
            ->assertJsonPath('summary.overdue', 1)
            ->assertJsonPath('summary.unassigned', 1)
            ->assertJsonPath('summary.cycle_days_median', 3) // median of 2 and 4 days
            ->assertJsonPath('summary.cycle_sample', 2)
            ->assertJsonPath('projects.0.name', 'Mine')
            ->assertJsonCount(1, 'projects')
            ->assertJsonPath('open_by_priority.3', ['key' => 'urgent', 'label' => 'Urgent', 'count' => 1]);
    }

    public function test_flow_has_one_bucket_per_day_or_week(): void
    {
        $this->done($this->mine, 0);
        $this->done($this->mine, 0);
        $this->done($this->mine, 9);

        $daily = $this->getJson('/api/reports?days=30')->assertOk()->json('flow');
        $this->assertCount(30, $daily);
        $this->assertSame(['from' => '2026-06-30', 'to' => '2026-06-30', 'created' => 0, 'completed' => 2], end($daily));

        $weekly = $this->getJson('/api/reports?days=84')->assertOk()->json('flow');
        $this->assertCount(12, $weekly);
        $this->assertSame('2026-04-08', $weekly[0]['from']);
        $this->assertSame(['2026-06-24', '2026-06-30', 2], [$weekly[11]['from'], $weekly[11]['to'], $weekly[11]['completed']]);
        $this->assertSame(1, $weekly[10]['completed']);
        $this->assertSame(3, array_sum(array_column($weekly, 'completed')));
    }

    public function test_people_and_projects(): void
    {
        $this->done($this->mine, 1, by: $this->pat);
        Task::factory()->for($this->mine)->create(['assignee_id' => $this->pat->id, 'due_date' => today()->subDays(2)]);
        Task::factory()->for($this->other)->create(['assignee_id' => $this->pat->id]);

        $this->getJson('/api/reports')
            ->assertOk()
            ->assertJsonPath('days', 30)
            ->assertJsonPath('people.0', ['id' => $this->pat->id, 'name' => 'Pat', 'completed' => 1, 'open' => 1, 'overdue' => 1])
            ->assertJsonPath('people.1.name', 'Me')
            ->assertJsonPath('by_project.0.total', 2)
            ->assertJsonPath('by_project.0.progress', 50)
            ->assertJsonCount(1, 'by_project');
    }

    public function test_one_project_at_a_time(): void
    {
        $second = Project::factory()->create(['owner_id' => $this->me->id]);
        $this->done($this->mine, 1);
        $this->done($second, 1);

        $this->getJson("/api/reports?project={$second->id}")
            ->assertOk()
            ->assertJsonPath('project_id', $second->id)
            ->assertJsonPath('summary.completed', 1)
            ->assertJsonCount(2, 'projects');

        $this->getJson("/api/reports?project={$this->other->id}")->assertNotFound();
    }

    public function test_bad_periods_are_refused(): void
    {
        $this->getJson('/api/reports?days=365')->assertUnprocessable();
    }
}
