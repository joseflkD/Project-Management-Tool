<?php

namespace Tests\Feature;

use App\Mail\ProjectInvitationMail;
use App\Models\Project;
use App\Models\ProjectInvitation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Env;
use Tests\TestCase;

class AppNameTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_name_defaults_to_tasklane_without_app_name(): void
    {
        $repository = Env::getRepository();
        $saved = $repository->get('APP_NAME');
        $repository->clear('APP_NAME');

        try {
            $config = require config_path('app.php');
            $this->assertSame('Tasklane', $config['name']);
        } finally {
            if ($saved !== null) {
                $repository->set('APP_NAME', $saved);
            }
        }
    }

    public function test_emails_show_tasklane_not_the_laravel_logo(): void
    {
        config(['app.name' => 'Tasklane']);
        $project = Project::factory()->create(['owner_id' => User::factory()->create()->id]);
        $invitation = new ProjectInvitation(['project_id' => $project->id, 'email' => 'new@example.com']);
        $invitation->refreshToken()->save();

        $html = (new ProjectInvitationMail($invitation))->render();

        $this->assertStringNotContainsString('Laravel', $html);
        $this->assertStringContainsString('Tasklane. All rights reserved.', $html);
    }
}
