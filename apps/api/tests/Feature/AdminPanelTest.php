<?php

namespace Tests\Feature;

use App\Filament\Resources\Projects\Pages\EditProject;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_sent_to_the_admin_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_non_admins_cannot_open_the_panel(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/admin')
            ->assertForbidden();
    }

    public function test_admins_can_open_the_panel_and_users_list(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/admin')->assertOk();
        $this->actingAs($admin)->get('/admin/users')->assertOk()->assertSee($admin->email);
    }

    public function test_admins_can_open_the_project_and_task_pages(): void
    {
        $admin = User::factory()->admin()->create();
        $task = Task::factory()->create(['title' => 'Visible in admin']);

        $this->actingAs($admin)->get('/admin/projects')->assertOk()->assertSee($task->project->name);
        $this->actingAs($admin)->get("/admin/projects/{$task->project_id}/edit")->assertOk();
        $this->actingAs($admin)->get('/admin/tasks')->assertOk()->assertSee('Visible in admin');
        $this->actingAs($admin)->get("/admin/tasks/{$task->id}/edit")->assertOk();
        $this->actingAs($admin)->get('/admin/tasks/create')->assertOk();
    }

    public function test_editing_members_keeps_the_owner(): void
    {
        $admin = User::factory()->admin()->create();
        $project = Project::factory()->create();
        $teammate = User::factory()->create();

        $this->actingAs($admin);

        Livewire::test(EditProject::class, ['record' => $project->getRouteKey()])
            ->fillForm(['members' => [$teammate->id]])
            ->call('save')
            ->assertHasNoFormErrors();

        $roles = $project->members()->pluck('role', 'users.id');
        $this->assertSame('owner', $roles[$project->owner_id]);
        $this->assertSame('member', $roles[$teammate->id]);
        $this->assertCount(2, $roles);

        // Saving the project doesn't turn a viewer into a member
        $project->members()->updateExistingPivot($teammate->id, ['role' => 'viewer']);
        Livewire::test(EditProject::class, ['record' => $project->getRouteKey()])->call('save')->assertHasNoFormErrors();
        $this->assertSame('viewer', $project->members()->pluck('role', 'users.id')[$teammate->id]);
    }
}
