<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class NotificationApiTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $member;

    private User $other;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create(['name' => 'Olga Owner']);
        $this->member = User::factory()->create(['name' => 'Sam Member']);
        $this->other = User::factory()->create(['name' => 'Kim Other']);
        $this->project = Project::factory()->create(['owner_id' => $this->owner->id]);
        $this->project->members()->attach([$this->member->id => ['role' => 'member'], $this->other->id => ['role' => 'member']]);
    }

    private function task(array $attributes = []): Task
    {
        return Task::factory()->for($this->project)->create([
            'status' => 'todo', 'assignee_id' => null, 'reporter_id' => $this->owner->id, ...$attributes,
        ]);
    }

    /** The types this person has, newest first. */
    private function typesFor(User $user): array
    {
        return UserNotification::for($user)->latest('id')->pluck('type')->all();
    }

    public function test_it_needs_a_login(): void
    {
        $this->getJson('/api/notifications')->assertUnauthorized();
        $this->postJson('/api/notifications/read-all', ['up_to' => 1])->assertUnauthorized();
    }

    public function test_being_given_a_task_when_it_is_created_or_edited(): void
    {
        Sanctum::actingAs($this->owner);
        $id = $this->postJson("/api/projects/{$this->project->id}/tasks", ['title' => 'Book the hall', 'assignee_id' => $this->member->id])->assertCreated()->json('id');
        $this->patchJson("/api/tasks/{$id}", ['title' => 'Book the big hall'])->assertOk();
        $this->assertSame(['task.assigned'], $this->typesFor($this->member));

        Sanctum::actingAs($this->member);
        $this->getJson('/api/notifications')
            ->assertOk()
            ->assertJsonPath('unread', 1)
            ->assertJsonPath('data.0.type', 'task.assigned')
            ->assertJsonPath('data.0.read', false)
            ->assertJsonPath('data.0.actor.name', 'Olga Owner')
            ->assertJsonPath('data.0.task.title', 'Book the big hall')
            ->assertJsonPath('data.0.project.id', $this->project->id);

        // Passed on before they looked: only the new person needs to know
        Sanctum::actingAs($this->owner);
        $this->patchJson("/api/tasks/{$id}", ['assignee_id' => $this->other->id])->assertOk();
        $this->assertSame([], $this->typesFor($this->member));
        $this->assertSame(['task.assigned'], $this->typesFor($this->other));
    }

    public function test_your_own_actions_do_not_notify_you(): void
    {
        $task = $this->task(['assignee_id' => $this->owner->id]);

        Sanctum::actingAs($this->owner);
        $this->postJson("/api/projects/{$this->project->id}/tasks", ['title' => 'Mine', 'assignee_id' => $this->owner->id])->assertCreated();
        $this->postJson("/api/tasks/{$task->id}/comments", ['body' => 'Note to self'])->assertCreated();
        $this->patchJson("/api/tasks/{$task->id}", ['status' => 'done'])->assertOk();

        $this->assertDatabaseCount('user_notifications', 0);
    }

    public function test_comments_reach_the_assignee_and_earlier_commenters_once_each(): void
    {
        $task = $this->task(['assignee_id' => $this->member->id]);

        Sanctum::actingAs($this->other);
        $this->postJson("/api/tasks/{$task->id}/comments", ['body' => 'One'])->assertCreated();
        $this->postJson("/api/tasks/{$task->id}/comments", ['body' => 'Two'])->assertCreated();
        $this->assertSame(['task.commented', 'task.commented'], $this->typesFor($this->member));
        $this->assertSame([], $this->typesFor($this->owner)); // created it, but it isn't theirs

        Sanctum::actingAs($this->member);
        $comment = $this->postJson("/api/tasks/{$task->id}/comments", ['body' => 'Three'])->assertCreated()->json('id');
        $this->assertSame(['task.commented'], $this->typesFor($this->other));

        // A deleted comment takes its notifications with it
        $this->deleteJson("/api/comments/{$comment}")->assertNoContent();
        $this->assertSame([], $this->typesFor($this->other));
    }

    public function test_finishing_a_task_tells_its_creator_and_reopening_takes_it_back(): void
    {
        $task = $this->task();

        Sanctum::actingAs($this->member);
        $this->patchJson("/api/tasks/{$task->id}", ['status' => 'review'])->assertOk();
        $this->assertSame([], $this->typesFor($this->owner));

        $this->postJson("/api/tasks/{$task->id}/move", ['status' => 'done', 'position' => 0])->assertOk();
        $this->assertSame(['task.finished'], $this->typesFor($this->owner));

        $this->patchJson("/api/tasks/{$task->id}", ['status' => 'todo'])->assertOk();
        $this->assertSame([], $this->typesFor($this->owner));
    }

    public function test_being_added_to_a_project(): void
    {
        $new = User::factory()->create();

        Sanctum::actingAs($this->owner);
        $this->postJson("/api/projects/{$this->project->id}/members", ['email' => $new->email])->assertCreated();

        Sanctum::actingAs($new);
        $this->getJson('/api/notifications')
            ->assertJsonPath('data.0.type', 'project.added')
            ->assertJsonPath('data.0.task', null);
    }

    public function test_people_who_left_the_project_neither_get_nor_see_them(): void
    {
        $task = $this->task(['assignee_id' => $this->member->id]);
        Sanctum::actingAs($this->member);
        $this->postJson("/api/tasks/{$task->id}/comments", ['body' => 'On it'])->assertCreated();
        Sanctum::actingAs($this->other);
        $this->postJson("/api/tasks/{$task->id}/comments", ['body' => 'Thanks'])->assertCreated();

        $this->project->members()->detach($this->member);
        $this->postJson("/api/tasks/{$task->id}/comments", ['body' => 'Anyone?'])->assertCreated();
        $this->assertSame(1, UserNotification::where('user_id', $this->member->id)->count());

        Sanctum::actingAs($this->member);
        $this->getJson('/api/notifications')->assertJsonPath('unread', 0)->assertJsonCount(0, 'data');
    }

    public function test_marking_one_or_all_as_read_only_touches_your_own(): void
    {
        $make = fn (User $user) => UserNotification::create([
            'user_id' => $user->id, 'actor_id' => $this->owner->id, 'project_id' => $this->project->id, 'type' => 'project.added',
        ]);
        [$first, $second, $theirs, $later] = [$make($this->member), $make($this->member), $make($this->other), $make($this->member)];

        Sanctum::actingAs($this->member);
        $this->postJson("/api/notifications/{$first->id}/read")->assertNoContent();
        $this->postJson("/api/notifications/{$theirs->id}/read")->assertNotFound();
        $this->getJson('/api/notifications')->assertJsonPath('unread', 2);

        $this->postJson('/api/notifications/read-all')->assertUnprocessable();
        $this->postJson('/api/notifications/read-all', ['up_to' => $second->id + 1])->assertNoContent();
        $this->assertNotNull($second->fresh()->read_at);
        $this->assertNull($theirs->fresh()->read_at);
        $this->assertNull($later->fresh()->read_at);
    }

    public function test_the_list_stops_at_30_and_old_read_ones_are_removed(): void
    {
        $base = ['user_id' => $this->member->id, 'actor_id' => $this->owner->id, 'project_id' => $this->project->id, 'type' => 'project.added'];
        foreach (range(1, 31) as $_) {
            UserNotification::create($base);
        }
        $old = UserNotification::create([...$base, 'read_at' => now()->subDays(61)]);
        $recent = UserNotification::create([...$base, 'read_at' => now()->subDays(59)]);

        Sanctum::actingAs($this->owner);
        $this->postJson("/api/projects/{$this->project->id}/tasks", ['title' => 'New', 'assignee_id' => $this->member->id])->assertCreated();
        $this->assertModelMissing($old);
        $this->assertModelExists($recent);

        Sanctum::actingAs($this->member);
        $this->getJson('/api/notifications')->assertJsonCount(30, 'data')->assertJsonPath('unread', 32);
    }

    public function test_deleting_the_task_or_the_account_that_did_it(): void
    {
        $task = $this->task();
        Sanctum::actingAs($this->owner);
        $this->patchJson("/api/tasks/{$task->id}", ['assignee_id' => $this->member->id])->assertOk();

        UserNotification::query()->update(['actor_id' => $this->other->id]);
        $this->other->delete();
        Sanctum::actingAs($this->member);
        $this->getJson('/api/notifications')->assertJsonPath('data.0.actor', null);

        $task->delete();
        $this->assertDatabaseCount('user_notifications', 0);
    }
}
