<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\ChecklistItem;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ChecklistApiTest extends TestCase
{
    use RefreshDatabase;

    private User $member;

    private Project $project;

    private Task $task;

    protected function setUp(): void
    {
        parent::setUp();

        $owner = User::factory()->create();
        $this->member = User::factory()->create();
        $this->project = Project::factory()->create(['owner_id' => $owner->id, 'key' => 'TL']);
        $this->project->members()->attach($this->member->id, ['role' => 'member']);
        $this->task = Task::factory()->for($this->project)->create();
    }

    private function add(string $body)
    {
        return $this->postJson("/api/tasks/{$this->task->id}/checklist", ['body' => $body]);
    }

    public function test_members_add_steps_in_order_and_the_task_shows_them(): void
    {
        Sanctum::actingAs($this->member);

        $this->add('  Design the hero ')->assertCreated()->assertJsonPath('body', 'Design the hero')->assertJsonPath('done', false);
        $this->add('Write the copy')->assertCreated();

        $this->getJson("/api/tasks/{$this->task->id}")
            ->assertJsonCount(2, 'checklist')
            ->assertJsonPath('checklist.0.body', 'Design the hero')
            ->assertJsonPath('checklist_total', 2)
            ->assertJsonPath('checklist_done', 0);
    }

    public function test_empty_long_and_too_many_steps_are_refused(): void
    {
        Sanctum::actingAs($this->member);

        $this->add('  ')->assertUnprocessable()->assertJsonPath('errors.body.0', 'Write the step first.');
        $this->add(str_repeat('a', ChecklistItem::MAX_LENGTH + 1))->assertUnprocessable();

        for ($i = 0; $i < ChecklistItem::MAX_PER_TASK; $i++) {
            $this->task->checklistItems()->create(['body' => "Step $i", 'position' => $i]);
        }
        $this->add('One more')->assertUnprocessable();
    }

    public function test_ticking_the_last_open_step_records_that_the_checklist_is_complete(): void
    {
        Sanctum::actingAs($this->member);
        $first = $this->add('One')->json('id');
        $second = $this->add('Two')->json('id');

        $this->patchJson("/api/checklist-items/$first", ['done' => true])->assertOk()->assertJsonPath('done', true);
        $this->assertSame(0, Activity::where('type', 'task.checklist_completed')->count());

        $this->patchJson("/api/checklist-items/$second", ['done' => true])->assertOk();
        $entry = Activity::where('type', 'task.checklist_completed')->sole();
        $this->assertSame(2, $entry->properties['steps']);

        // Ticking it again, or renaming, records nothing more
        $this->patchJson("/api/checklist-items/$second", ['done' => true])->assertOk();
        $this->patchJson("/api/checklist-items/$second", ['body' => 'Two, renamed'])->assertOk()->assertJsonPath('body', 'Two, renamed');
        $this->assertSame(1, Activity::where('type', 'task.checklist_completed')->count());

        $this->patchJson("/api/checklist-items/$second", ['done' => false])->assertOk()->assertJsonPath('done', false);
        $this->getJson("/api/projects/{$this->project->id}/tasks")
            ->assertJsonPath('0.checklist_total', 2)
            ->assertJsonPath('0.checklist_done', 1);
    }

    public function test_steps_can_be_reordered_with_the_full_list_only(): void
    {
        Sanctum::actingAs($this->member);
        $a = $this->add('A')->json('id');
        $b = $this->add('B')->json('id');
        $c = $this->add('C')->json('id');

        $this->putJson("/api/tasks/{$this->task->id}/checklist/order", ['ids' => [$c, $a, $b]])
            ->assertOk()
            ->assertJsonPath('0.body', 'C')
            ->assertJsonPath('2.body', 'B');

        $this->putJson("/api/tasks/{$this->task->id}/checklist/order", ['ids' => [$a, $b]])->assertUnprocessable();
        $other = Task::factory()->for($this->project)->create()->checklistItems()->create(['body' => 'X'])->id;
        $this->putJson("/api/tasks/{$this->task->id}/checklist/order", ['ids' => [$a, $b, $other]])->assertUnprocessable();
    }

    public function test_steps_are_removed_one_by_one_and_with_their_task(): void
    {
        Sanctum::actingAs($this->member);
        $id = $this->add('A')->json('id');
        $this->add('B')->assertCreated();

        $this->deleteJson("/api/checklist-items/$id")->assertNoContent();
        $this->assertSame(1, ChecklistItem::count());

        $this->task->delete();
        $this->assertSame(0, ChecklistItem::count());
    }

    public function test_people_outside_the_project_cannot_touch_the_checklist(): void
    {
        $item = $this->task->checklistItems()->create(['body' => 'A']);
        Sanctum::actingAs(User::factory()->create());

        $this->add('Sneaky')->assertForbidden();
        $this->patchJson("/api/checklist-items/{$item->id}", ['done' => true])->assertForbidden();
        $this->deleteJson("/api/checklist-items/{$item->id}")->assertForbidden();
        $this->putJson("/api/tasks/{$this->task->id}/checklist/order", ['ids' => [$item->id]])->assertForbidden();
    }
}
