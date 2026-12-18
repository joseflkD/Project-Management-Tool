<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskComment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TaskCommentApiTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $member;

    private User $other;

    private Project $project;

    private Task $task;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create();
        $this->member = User::factory()->create(['name' => 'Sam Member']);
        $this->other = User::factory()->create();
        $this->project = Project::factory()->create(['owner_id' => $this->owner->id, 'key' => 'TL']);
        $this->project->members()->attach([$this->member->id => ['role' => 'member'], $this->other->id => ['role' => 'member']]);
        $this->task = Task::factory()->for($this->project)->create();
    }

    private function comment(string $body = 'Looks good')
    {
        return $this->postJson("/api/tasks/{$this->task->id}/comments", ['body' => $body]);
    }

    public function test_a_member_can_comment_and_everyone_on_the_project_sees_it(): void
    {
        Sanctum::actingAs($this->member);
        $this->comment("  Looks good\nShip it  ")
            ->assertCreated()
            ->assertJsonPath('body', "Looks good\nShip it")
            ->assertJsonPath('user.name', 'Sam Member')
            ->assertJsonPath('edited_at', null)
            ->assertJsonPath('can.update', true)
            ->assertJsonPath('can.delete', true);
        $this->assertSame('task.commented', Activity::latest('id')->value('type'));
        $this->assertArrayNotHasKey('body', Activity::latest('id')->first()->properties ?? []);

        Sanctum::actingAs($this->other);
        $this->comment('Second')->assertCreated();
        $this->getJson("/api/tasks/{$this->task->id}/comments")
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonPath('0.body', "Looks good\nShip it")
            ->assertJsonPath('0.can.update', false)
            ->assertJsonPath('0.can.delete', false)
            ->assertJsonPath('1.can.update', true);
    }

    public function test_people_outside_the_project_can_neither_read_nor_comment(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson("/api/tasks/{$this->task->id}/comments")->assertForbidden();
        $this->comment()->assertForbidden();
    }

    public function test_empty_and_overlong_comments_are_refused(): void
    {
        Sanctum::actingAs($this->member);

        $this->comment('   ')->assertUnprocessable()->assertJsonPath('errors.body.0', 'Write something first.');
        $this->comment(str_repeat('a', TaskComment::MAX_LENGTH + 1))->assertUnprocessable();
        $this->assertSame(0, TaskComment::count());
    }

    public function test_only_the_author_can_edit_and_editing_marks_it(): void
    {
        Sanctum::actingAs($this->member);
        $id = $this->comment('First draft')->json('id');

        Sanctum::actingAs($this->owner);
        $this->patchJson("/api/comments/$id", ['body' => 'Hijacked'])->assertForbidden();

        Sanctum::actingAs($this->member);
        $this->patchJson("/api/comments/$id", ['body' => 'First draft'])->assertOk()->assertJsonPath('edited_at', null);
        $this->patchJson("/api/comments/$id", ['body' => 'Final'])
            ->assertOk()
            ->assertJsonPath('body', 'Final');
        $this->assertNotNull(TaskComment::find($id)->edited_at);
    }

    public function test_the_author_and_the_owner_can_delete_but_other_members_cannot(): void
    {
        Sanctum::actingAs($this->member);
        $first = $this->comment('One')->json('id');
        $second = $this->comment('Two')->json('id');

        Sanctum::actingAs($this->other);
        $this->deleteJson("/api/comments/$first")->assertForbidden();

        Sanctum::actingAs($this->member);
        $this->deleteJson("/api/comments/$first")->assertNoContent();

        Sanctum::actingAs($this->owner);
        $this->deleteJson("/api/comments/$second")->assertNoContent();
        $this->assertSame(0, TaskComment::count());
    }

    public function test_someone_who_left_the_project_can_no_longer_change_their_comments(): void
    {
        Sanctum::actingAs($this->member);
        $id = $this->comment()->json('id');
        $this->project->members()->detach($this->member->id);

        $this->patchJson("/api/comments/$id", ['body' => 'Changed'])->assertForbidden();
        $this->deleteJson("/api/comments/$id")->assertForbidden();
    }

    public function test_comments_are_counted_in_lists_and_go_with_the_task(): void
    {
        Sanctum::actingAs($this->member);
        $this->comment()->assertCreated();
        $this->comment()->assertCreated();

        $this->getJson("/api/projects/{$this->project->id}/tasks")->assertJsonPath('0.comments_count', 2);
        $this->getJson("/api/tasks/{$this->task->id}")->assertJsonPath('comments_count', 2);

        Sanctum::actingAs($this->owner);
        $this->deleteJson("/api/tasks/{$this->task->id}")->assertNoContent();
        $this->assertSame(0, TaskComment::count());
    }

    public function test_comments_stay_without_a_name_when_the_author_deletes_their_account(): void
    {
        Sanctum::actingAs($this->member);
        $this->comment('Still useful')->assertCreated();
        $this->member->delete();

        Sanctum::actingAs($this->owner);
        $this->getJson("/api/tasks/{$this->task->id}/comments")
            ->assertJsonPath('0.body', 'Still useful')
            ->assertJsonPath('0.user', null);
    }
}
