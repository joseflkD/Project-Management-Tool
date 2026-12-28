<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskAttachment;
use App\Models\TaskComment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CommentAttachmentApiTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $member;

    private Project $project;

    private Task $task;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake(TaskAttachment::DISK);

        $this->owner = User::factory()->create();
        $this->member = User::factory()->create();
        $this->project = Project::factory()->create(['owner_id' => $this->owner->id, 'key' => 'TL']);
        $this->project->members()->attach($this->member->id, ['role' => 'member']);
        $this->task = Task::factory()->for($this->project)->create();
        Sanctum::actingAs($this->member);
    }

    private function upload(string $name = 'shot.png'): int
    {
        return $this->postJson("/api/tasks/{$this->task->id}/attachments", ['file' => UploadedFile::fake()->image($name), 'for_comment' => '1'])
            ->assertCreated()->json('id');
    }

    private function comment(array $files, string $body = '')
    {
        return $this->postJson("/api/tasks/{$this->task->id}/comments", ['body' => $body, 'attachment_ids' => $files]);
    }

    public function test_a_comment_can_have_files_which_are_not_the_tasks_own(): void
    {
        $ids = [$this->upload('one.png'), $this->upload('two.png')];
        $this->assertSame(0, Activity::where('type', 'task.attachment_added')->count());

        $this->comment($ids, 'See these')
            ->assertCreated()
            ->assertJsonPath('body', 'See these')
            ->assertJsonPath('attachments.0.name', 'one.png')
            ->assertJsonPath('attachments.1.name', 'two.png')
            ->assertJsonPath('attachments.0.can.delete', false);

        $list = $this->getJson("/api/tasks/{$this->task->id}/comments")->assertOk()->assertJsonCount(2, '0.attachments');
        $this->get($list->json('0.attachments.0.url'))->assertOk();
        $this->getJson("/api/tasks/{$this->task->id}")->assertJsonCount(0, 'attachments')->assertJsonPath('attachments_count', 0);
    }

    public function test_a_waiting_file_is_not_shown_on_the_task(): void
    {
        $this->upload();
        $this->getJson("/api/tasks/{$this->task->id}")->assertJsonCount(0, 'attachments');
    }

    public function test_files_can_go_without_text_but_not_nothing_at_all(): void
    {
        $this->comment([$this->upload()])->assertCreated()->assertJsonPath('body', '');
        $this->comment([])->assertUnprocessable()->assertJsonValidationErrors('body');
    }

    public function test_only_your_own_waiting_files_on_this_task_can_be_used(): void
    {
        $mine = $this->upload();
        $this->comment([$mine])->assertCreated();
        $this->comment([$mine], 'Again')->assertUnprocessable()->assertJsonValidationErrors('attachment_ids');

        $theirs = $this->upload();
        $elsewhere = Task::factory()->for($this->project)->create();
        $this->postJson("/api/tasks/{$elsewhere->id}/comments", ['body' => 'x', 'attachment_ids' => [$theirs]])->assertUnprocessable();
        Sanctum::actingAs($this->owner);
        $this->comment([$theirs], 'Not mine')->assertUnprocessable();

        // Nothing half-posted
        $this->assertSame(1, TaskComment::count());
    }

    public function test_a_comment_takes_up_to_five_files(): void
    {
        $this->comment(array_map(fn () => $this->upload(), range(1, 6)), 'Many')
            ->assertUnprocessable()->assertJsonPath('errors.attachment_ids.0', 'A comment can have up to 5 files.');
    }

    public function test_the_author_can_remove_files_by_editing(): void
    {
        $ids = [$this->upload('one.png'), $this->upload('two.png')];
        $id = $this->comment($ids)->json('id');
        $path = TaskAttachment::find($ids[0])->path;

        $this->patchJson("/api/comments/{$id}", ['body' => '', 'attachment_ids' => []])->assertUnprocessable();
        // Text alone leaves the files as they are
        $this->patchJson("/api/comments/{$id}", ['body' => 'Hello'])->assertOk()->assertJsonCount(2, 'attachments');
        $this->patchJson("/api/comments/{$id}", ['body' => '', 'attachment_ids' => [$ids[1]]])
            ->assertOk()->assertJsonCount(1, 'attachments')->assertJsonPath('attachments.0.name', 'two.png');
        Storage::disk(TaskAttachment::DISK)->assertMissing($path);

        $this->deleteJson("/api/attachments/{$ids[1]}")->assertForbidden();
    }

    public function test_deleting_a_comment_removes_its_files(): void
    {
        $file = $this->upload();
        $path = TaskAttachment::find($file)->path;
        $id = $this->comment([$file])->json('id');

        $this->deleteJson("/api/comments/{$id}")->assertNoContent();
        $this->assertModelMissing((new TaskAttachment)->forceFill(['id' => $file]));
        Storage::disk(TaskAttachment::DISK)->assertMissing($path);
    }

    public function test_files_whose_comment_never_came_are_cleared_away(): void
    {
        $old = TaskAttachment::find($this->upload());
        $this->travel(TaskAttachment::PENDING_MINUTES + 1)->minutes();
        $new = $this->upload();

        $this->assertSame([$new], TaskAttachment::pluck('id')->all());
        Storage::disk(TaskAttachment::DISK)->assertMissing($old->path);
    }

    public function test_viewers_cannot_add_files_to_comments(): void
    {
        $this->project->members()->updateExistingPivot($this->member->id, ['role' => 'viewer']);
        $this->postJson("/api/tasks/{$this->task->id}/attachments", ['file' => UploadedFile::fake()->image('a.png'), 'for_comment' => '1'])->assertForbidden();
    }
}
