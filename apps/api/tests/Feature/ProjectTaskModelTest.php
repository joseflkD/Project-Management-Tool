<?php

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectTaskModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_task_numbers_are_sequential_per_project(): void
    {
        $web = Project::factory()->create(['key' => 'tl']);
        $mobile = Project::factory()->create(['key' => 'MOB']);

        $first = Task::factory()->for($web)->create();
        $second = Task::factory()->for($web)->create();
        $other = Task::factory()->for($mobile)->create();

        $this->assertSame('TL', $web->fresh()->key);
        $this->assertSame([1, 2, 1], [$first->number, $second->number, $other->number]);
        $this->assertSame('TL-2', $second->fresh()->code);
        $this->assertSame(2, $web->fresh()->task_counter);
    }

    public function test_numbers_are_not_reused_after_a_delete(): void
    {
        $project = Project::factory()->create();
        Task::factory()->for($project)->count(2)->create();
        $project->tasks()->latest('id')->first()->delete();

        $this->assertSame(3, Task::factory()->for($project)->create()->number);
    }

    public function test_completed_at_follows_the_status(): void
    {
        $task = Task::factory()->create();
        $this->assertNull($task->completed_at);

        $task->update(['status' => TaskStatus::Done]);
        $this->assertNotNull($task->fresh()->completed_at);

        $task->update(['status' => TaskStatus::Review]);
        $this->assertNull($task->fresh()->completed_at);
    }

    public function test_the_owner_becomes_a_member(): void
    {
        $project = Project::factory()->create();

        $this->assertSame('owner', $project->members()->first()->pivot->role);
        $this->assertTrue($project->members->contains($project->owner_id));
    }

    public function test_deleting_a_project_deletes_its_tasks(): void
    {
        $project = Project::factory()->create();
        Task::factory()->for($project)->count(3)->create();

        $project->delete();

        $this->assertDatabaseCount('tasks', 0);
        $this->assertDatabaseCount('project_user', 0);
    }
}
