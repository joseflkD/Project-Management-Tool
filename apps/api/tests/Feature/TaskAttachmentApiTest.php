<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskAttachment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TaskAttachmentApiTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $member;

    private Project $project;

    private Task $task;

    private const DOCX = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake(TaskAttachment::DISK);

        $this->owner = User::factory()->create();
        $this->member = User::factory()->create();
        $this->project = Project::factory()->create(['owner_id' => $this->owner->id, 'key' => 'TL']);
        $this->project->members()->attach($this->member->id, ['role' => 'member']);
        $this->task = Task::factory()->for($this->project)->create();
    }

    private function upload(UploadedFile $file, ?Task $task = null)
    {
        return $this->postJson('/api/tasks/'.($task ?? $this->task)->id.'/attachments', ['file' => $file]);
    }

    public function test_a_member_can_attach_an_image_and_fetch_it_through_its_link(): void
    {
        Sanctum::actingAs($this->member);

        $response = $this->upload(UploadedFile::fake()->image('Screen shot.png', 40, 30))
            ->assertCreated()
            ->assertJsonPath('name', 'Screen shot.png')
            ->assertJsonPath('mime', 'image/png')
            ->assertJsonPath('is_image', true)
            ->assertJsonPath('user.id', $this->member->id)
            ->assertJsonPath('can.delete', true);

        $attachment = TaskAttachment::sole();
        $this->assertStringStartsWith("projects/{$this->project->id}/tasks/{$this->task->id}/", $attachment->path);
        $this->assertStringEndsWith('.png', $attachment->path);
        Storage::disk(TaskAttachment::DISK)->assertExists($attachment->path);
        $this->assertSame('task.attachment_added', Activity::latest('id')->value('type'));

        // The signed link works without a token; images open in the browser
        $this->app['auth']->forgetGuards();
        $file = $this->get($response->json('url'))->assertOk();
        $this->assertSame('image/png', $file->headers->get('Content-Type'));
        $this->assertSame('nosniff', $file->headers->get('X-Content-Type-Options'));
        $this->assertStringStartsWith('inline', $file->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('attachment', $this->get($response->json('download_url'))->headers->get('Content-Disposition'));
    }

    public function test_documents_always_download(): void
    {
        Sanctum::actingAs($this->member);
        $url = $this->upload(UploadedFile::fake()->create('notes.docx', 20, self::DOCX))
            ->assertCreated()
            ->assertJsonPath('is_image', false)
            ->json('url');

        $this->assertStringStartsWith('attachment', $this->get($url)->headers->get('Content-Disposition'));
    }

    public function test_the_link_needs_a_valid_signature(): void
    {
        Sanctum::actingAs($this->member);
        $url = $this->upload(UploadedFile::fake()->image('a.png'))->json('url');

        $this->get(preg_replace('/signature=[^&]+/', 'signature=nope', $url))->assertForbidden();
        $this->get('/api/attachments/'.TaskAttachment::sole()->id)->assertForbidden();
    }

    public function test_unsupported_disguised_and_oversized_files_are_refused(): void
    {
        Sanctum::actingAs($this->member);

        $this->upload(UploadedFile::fake()->create('logo.svg', 2, 'image/svg+xml'))->assertUnprocessable()->assertJsonValidationErrors('file');
        $this->upload(UploadedFile::fake()->create('page.html', 2, 'text/html'))->assertUnprocessable();
        // An HTML page renamed to look like an image
        $this->upload(UploadedFile::fake()->create('photo.png', 2, 'text/html'))->assertUnprocessable();
        // A text file with a name that isn't allowed
        $this->upload(UploadedFile::fake()->create('run.sh', 2, 'text/plain'))->assertUnprocessable();
        $this->upload(UploadedFile::fake()->create('big.pdf', TaskAttachment::MAX_KB + 1, 'application/pdf'))
            ->assertUnprocessable()
            ->assertJsonPath('errors.file.0', 'Files can be up to 4 MB.');

        $this->assertSame(0, TaskAttachment::count());
    }

    public function test_a_task_holds_a_limited_number_of_files(): void
    {
        Sanctum::actingAs($this->member);
        for ($i = 0; $i < TaskAttachment::MAX_PER_TASK; $i++) {
            $this->task->attachments()->create(['disk' => TaskAttachment::DISK, 'path' => "x/$i.txt", 'name' => "$i.txt", 'mime' => 'text/plain', 'size' => 1]);
        }

        $this->upload(UploadedFile::fake()->create('one-more.txt', 1, 'text/plain'))->assertUnprocessable();
    }

    public function test_people_outside_the_project_cannot_attach(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->upload(UploadedFile::fake()->image('a.png'))->assertForbidden();
    }

    public function test_files_are_shown_with_the_task_and_counted_in_lists(): void
    {
        Sanctum::actingAs($this->member);
        $this->upload(UploadedFile::fake()->image('a.png'))->assertCreated();
        $this->upload(UploadedFile::fake()->create('b.pdf', 10, 'application/pdf'))->assertCreated();

        $this->getJson("/api/tasks/{$this->task->id}")
            ->assertJsonCount(2, 'attachments')
            ->assertJsonPath('attachments.1.name', 'b.pdf');
        $this->getJson("/api/projects/{$this->project->id}/tasks")
            ->assertJsonPath('0.attachments_count', 2);
    }

    public function test_the_uploader_and_the_owner_can_remove_a_file_but_other_members_cannot(): void
    {
        Sanctum::actingAs($this->member);
        $this->upload(UploadedFile::fake()->image('a.png'))->assertCreated();
        $this->upload(UploadedFile::fake()->image('b.png'))->assertCreated();
        [$first, $second] = TaskAttachment::orderBy('id')->get();

        $other = User::factory()->create();
        $this->project->members()->attach($other->id, ['role' => 'member']);
        Sanctum::actingAs($other);
        $this->deleteJson("/api/attachments/{$first->id}")->assertForbidden();

        Sanctum::actingAs($this->member);
        $this->deleteJson("/api/attachments/{$first->id}")->assertNoContent();
        Storage::disk(TaskAttachment::DISK)->assertMissing($first->path);
        $this->assertSame('task.attachment_removed', Activity::latest('id')->value('type'));

        Sanctum::actingAs($this->owner);
        $this->deleteJson("/api/attachments/{$second->id}")->assertNoContent();
        $this->assertSame(0, TaskAttachment::count());
    }

    public function test_deleting_a_task_or_a_project_removes_its_files(): void
    {
        Sanctum::actingAs($this->owner);
        $other = Task::factory()->for($this->project)->create();
        $this->upload(UploadedFile::fake()->image('a.png'))->assertCreated();
        $this->upload(UploadedFile::fake()->image('b.png'), $other)->assertCreated();
        [$first, $second] = TaskAttachment::orderBy('id')->get();

        $this->deleteJson("/api/tasks/{$this->task->id}")->assertNoContent();
        Storage::disk(TaskAttachment::DISK)->assertMissing($first->path);
        Storage::disk(TaskAttachment::DISK)->assertExists($second->path);

        $this->deleteJson("/api/projects/{$this->project->id}")->assertNoContent();
        Storage::disk(TaskAttachment::DISK)->assertMissing($second->path);
        $this->assertSame(0, TaskAttachment::count());
    }
}
