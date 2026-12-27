<?php

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProjectApiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        Sanctum::actingAs($this->user);
    }

    public function test_projects_require_a_login(): void
    {
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/projects')->assertUnauthorized();
    }

    public function test_the_list_shows_only_my_projects_with_progress(): void
    {
        $mine = Project::factory()->create(['owner_id' => $this->user->id, 'name' => 'Mine']);
        Task::factory()->for($mine)->status(TaskStatus::Done)->create();
        Task::factory()->for($mine)->count(3)->create();

        $shared = Project::factory()->create(['name' => 'Shared with me']);
        $shared->members()->attach($this->user, ['role' => 'member']);

        Project::factory()->create(['name' => 'Not mine']);

        $response = $this->getJson('/api/projects')->assertOk();

        $this->assertEqualsCanonicalizing(['Mine', 'Shared with me'], array_column($response->json(), 'name'));
        $mineJson = collect($response->json())->firstWhere('name', 'Mine');
        $this->assertSame([4, 1, 25], [$mineJson['tasks_total'], $mineJson['tasks_done'], $mineJson['progress']]);
        $this->assertSame(['contribute' => true, 'update' => true, 'delete' => true], $mineJson['can']);
        $this->assertSame(['contribute' => true, 'update' => false, 'delete' => false], collect($response->json())->firstWhere('name', 'Shared with me')['can']);
    }

    public function test_creating_a_project_makes_me_the_owner_and_suggests_a_key(): void
    {
        $this->postJson('/api/projects', ['name' => 'Mobile App', 'due_date' => '2027-03-01'])
            ->assertCreated()
            ->assertJsonPath('key', 'MA')
            ->assertJsonPath('owner.id', $this->user->id)
            ->assertJsonPath('members.0.role', 'owner')
            ->assertJsonPath('status', 'active')
            ->assertJsonPath('due_date', '2027-03-01');

        // Same initials again → next free key.
        $this->postJson('/api/projects', ['name' => 'Marketing Assets'])->assertJsonPath('key', 'MA2');
        // One word → first three letters.
        $this->postJson('/api/projects', ['name' => 'website'])->assertJsonPath('key', 'WEB');
    }

    public function test_a_chosen_key_is_validated(): void
    {
        Project::factory()->create(['key' => 'TL']);

        $this->postJson('/api/projects', ['name' => 'Dup', 'key' => 'tl'])
            ->assertUnprocessable()->assertJsonValidationErrors(['key']);
        $this->postJson('/api/projects', ['name' => 'Bad', 'key' => '1AB'])
            ->assertUnprocessable()->assertJsonValidationErrors(['key']);
        $this->postJson('/api/projects', ['name' => 'Good', 'key' => 'web'])
            ->assertCreated()->assertJsonPath('key', 'WEB');
        $this->postJson('/api/projects', ['name' => '', 'start_date' => '2027-02-01', 'due_date' => '2027-01-01'])
            ->assertUnprocessable()->assertJsonValidationErrors(['name', 'due_date']);
    }

    public function test_members_can_view_but_only_the_owner_can_change(): void
    {
        $project = Project::factory()->create();
        $project->members()->attach($this->user, ['role' => 'member']);

        $this->getJson("/api/projects/{$project->id}")->assertOk()->assertJsonPath('id', $project->id);
        $this->patchJson("/api/projects/{$project->id}", ['name' => 'Renamed'])->assertForbidden();
        $this->deleteJson("/api/projects/{$project->id}")->assertForbidden();
    }

    public function test_outsiders_cannot_see_a_project_or_its_tasks(): void
    {
        $project = Project::factory()->create();

        $this->getJson("/api/projects/{$project->id}")->assertForbidden();
        $this->getJson("/api/projects/{$project->id}/tasks")->assertForbidden();
    }

    public function test_the_owner_can_update_and_delete(): void
    {
        $project = Project::factory()->create(['owner_id' => $this->user->id, 'key' => 'OLD']);
        Task::factory()->for($project)->create();

        $this->patchJson("/api/projects/{$project->id}", ['name' => 'Renamed', 'status' => 'on_hold', 'key' => 'OLD'])
            ->assertOk()
            ->assertJsonPath('name', 'Renamed')
            ->assertJsonPath('status', 'on_hold')
            ->assertJsonPath('status_label', 'On hold');

        $this->deleteJson("/api/projects/{$project->id}")->assertNoContent();
        $this->assertDatabaseCount('projects', 0);
        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_project_tasks_come_in_board_order(): void
    {
        $project = Project::factory()->create(['owner_id' => $this->user->id, 'key' => 'TL']);
        Task::factory()->for($project)->status(TaskStatus::Done)->create(['title' => 'Done one']);
        Task::factory()->for($project)->status(TaskStatus::Review)->create(['title' => 'In review']);
        Task::factory()->for($project)->create(['title' => 'To do']);

        $this->getJson("/api/projects/{$project->id}/tasks")
            ->assertOk()
            ->assertJsonPath('0.title', 'To do')
            ->assertJsonPath('1.title', 'In review')
            ->assertJsonPath('2.title', 'Done one')
            ->assertJsonPath('0.code', 'TL-3');
    }

    public function test_admins_can_manage_any_project(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        $project = Project::factory()->create();

        $this->getJson("/api/projects/{$project->id}")->assertOk();
        $this->patchJson("/api/projects/{$project->id}", ['name' => 'By admin'])->assertOk();
    }

    public function test_a_new_project_gets_the_color_i_use_least(): void
    {
        $colors = [];
        foreach (range(1, 9) as $n) {
            $colors[] = $this->postJson('/api/projects', ['name' => "Project {$n}", 'key' => "P{$n}"])->assertCreated()->json('color');
        }

        $this->assertSame([...Project::COLORS, Project::COLORS[0]], $colors);
    }

    public function test_the_color_can_be_chosen_and_changed(): void
    {
        $id = $this->postJson('/api/projects', ['name' => 'Site', 'color' => 'teal'])->assertCreated()->assertJsonPath('color', 'teal')->json('id');

        $this->patchJson("/api/projects/{$id}", ['color' => 'pink'])->assertOk()->assertJsonPath('color', 'pink');
        $this->patchJson("/api/projects/{$id}", ['color' => 'plaid'])->assertUnprocessable()->assertJsonValidationErrors('color');
    }
}
