<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\Label;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LabelApiTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $member;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create();
        $this->member = User::factory()->create();
        $this->project = Project::factory()->create(['owner_id' => $this->owner->id, 'key' => 'TL']);
        $this->project->members()->attach($this->member->id, ['role' => 'member']);
    }

    private function label(string $name, string $color = 'blue', ?Project $project = null): Label
    {
        return ($project ?? $this->project)->labels()->create(['name' => $name, 'color' => $color]);
    }

    public function test_members_create_and_list_labels_a_to_z(): void
    {
        Sanctum::actingAs($this->member);

        $this->postJson("/api/projects/{$this->project->id}/labels", ['name' => '  Needs   design ', 'color' => 'violet'])
            ->assertCreated()
            ->assertJsonPath('name', 'Needs design')
            ->assertJsonPath('color', 'violet');
        $this->postJson("/api/projects/{$this->project->id}/labels", ['name' => 'Blocked', 'color' => 'red'])->assertCreated();

        $this->getJson("/api/projects/{$this->project->id}/labels")
            ->assertOk()
            ->assertJsonPath('0.name', 'Blocked')
            ->assertJsonPath('1.name', 'Needs design');
    }

    public function test_names_are_unique_per_project_whatever_the_case_and_colors_are_checked(): void
    {
        Sanctum::actingAs($this->member);
        $this->label('Blocked');
        $other = Project::factory()->create(['owner_id' => $this->member->id]);
        $this->label('Blocked', 'red', $other); // another project's is fine

        $this->postJson("/api/projects/{$this->project->id}/labels", ['name' => 'BLOCKED', 'color' => 'red'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.name.0', 'This project already has a label with that name.');
        $this->postJson("/api/projects/{$this->project->id}/labels", ['name' => 'Nice', 'color' => 'chartreuse'])
            ->assertUnprocessable()->assertJsonValidationErrors('color');
        $this->postJson("/api/projects/{$this->project->id}/labels", ['name' => str_repeat('x', 31), 'color' => 'red'])
            ->assertUnprocessable()->assertJsonValidationErrors('name');
    }

    public function test_a_project_holds_a_limited_number_of_labels(): void
    {
        Sanctum::actingAs($this->member);
        for ($i = 0; $i < Label::MAX_PER_PROJECT; $i++) {
            $this->label("L$i");
        }

        $this->postJson("/api/projects/{$this->project->id}/labels", ['name' => 'One more', 'color' => 'red'])->assertUnprocessable();
    }

    public function test_outsiders_cannot_see_or_change_labels(): void
    {
        $label = $this->label('Blocked');
        Sanctum::actingAs(User::factory()->create());

        $this->getJson("/api/projects/{$this->project->id}/labels")->assertForbidden();
        $this->postJson("/api/projects/{$this->project->id}/labels", ['name' => 'X', 'color' => 'red'])->assertForbidden();
        $this->patchJson("/api/labels/{$label->id}", ['name' => 'Y'])->assertForbidden();
        $this->deleteJson("/api/labels/{$label->id}")->assertForbidden();
    }

    public function test_members_rename_and_recolor_but_only_the_owner_deletes(): void
    {
        $label = $this->label('Blokced');
        $task = Task::factory()->for($this->project)->create();
        $task->labels()->attach($label);

        Sanctum::actingAs($this->member);
        $this->patchJson("/api/labels/{$label->id}", ['name' => 'Blocked', 'color' => 'red'])
            ->assertOk()->assertJsonPath('name', 'Blocked')->assertJsonPath('color', 'red');
        $this->patchJson("/api/labels/{$label->id}", ['name' => 'blocked'])->assertOk(); // its own name, other case
        $this->deleteJson("/api/labels/{$label->id}")->assertForbidden();

        Sanctum::actingAs($this->owner);
        $this->deleteJson("/api/labels/{$label->id}")->assertNoContent();
        $this->assertSame(0, $task->labels()->count());
    }

    public function test_tasks_take_labels_when_created_and_updated(): void
    {
        $blocked = $this->label('Blocked', 'red');
        $design = $this->label('Design', 'violet');
        Sanctum::actingAs($this->member);

        $id = $this->postJson("/api/projects/{$this->project->id}/tasks", ['title' => 'Hero', 'label_ids' => [$design->id, $blocked->id]])
            ->assertCreated()
            ->assertJsonCount(2, 'labels')
            ->assertJsonPath('labels.0.name', 'Blocked')
            ->json('id');

        $this->patchJson("/api/tasks/$id", ['label_ids' => [$design->id]])
            ->assertOk()
            ->assertJsonCount(1, 'labels');
        $entry = Activity::latest('id')->first();
        $this->assertSame('task.updated', $entry->type);
        $this->assertSame(['labels'], $entry->properties['fields']);

        // Unchanged labels record nothing; other fields leave labels alone
        $count = Activity::count();
        $this->patchJson("/api/tasks/$id", ['label_ids' => [$design->id]])->assertOk();
        $this->patchJson("/api/tasks/$id", ['priority' => 'high'])->assertOk()->assertJsonCount(1, 'labels');
        $this->assertSame($count + 1, Activity::count());

        $this->getJson("/api/projects/{$this->project->id}/tasks")->assertJsonPath('0.labels.0.name', 'Design');
    }

    public function test_a_task_only_takes_its_own_projects_labels_and_a_limited_number(): void
    {
        $theirs = $this->label('Theirs', 'red', Project::factory()->create());
        $task = Task::factory()->for($this->project)->create();
        Sanctum::actingAs($this->member);

        $this->patchJson("/api/tasks/{$task->id}", ['label_ids' => [$theirs->id]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['label_ids.0' => 'One of the labels isn\'t in this project.']);

        $ids = collect(range(1, Label::MAX_PER_TASK + 1))->map(fn ($i) => $this->label("L$i")->id)->all();
        $this->patchJson("/api/tasks/{$task->id}", ['label_ids' => $ids])->assertUnprocessable()->assertJsonValidationErrors('label_ids');
        $this->assertSame(0, $task->labels()->count());
    }

    public function test_deleting_a_project_removes_its_labels(): void
    {
        $this->label('Blocked');
        Sanctum::actingAs($this->owner);

        $this->deleteJson("/api/projects/{$this->project->id}")->assertNoContent();
        $this->assertSame(0, Label::count());
    }
}
