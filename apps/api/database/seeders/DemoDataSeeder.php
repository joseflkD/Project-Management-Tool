<?php

namespace Database\Seeders;

use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Sample projects and tasks for local development, so the dashboard and
 * admin panel have something to show. Every existing user is added to
 * the sample projects. Only runs when APP_ENV=local.
 */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        if (Project::where('key', 'TL')->exists()) {
            $this->command?->info('Demo data already present: skipped.');

            return;
        }

        $teammates = User::factory()->count(3)->create();
        $people = User::all();
        $owner = $people->firstWhere('is_admin', true) ?? $people->first();

        $projects = [
            ['name' => 'Tasklane Web', 'key' => 'TL', 'description' => 'The Tasklane web app.'],
            ['name' => 'Mobile App', 'key' => 'MOB', 'description' => 'iOS and Android companion app.'],
            ['name' => 'Marketing Site', 'key' => 'MKT', 'description' => 'Public website and docs.'],
        ];

        $titles = collect([
            'Set up CI pipeline', 'Design onboarding flow', 'Fix login redirect loop',
            'Add dark mode to settings', 'Write API docs for tasks', 'Sprint planning board view',
            'Crash when uploading large files', 'Email notifications for mentions', 'Improve search ranking',
            'Refactor auth middleware', 'Burn-down chart tooltip', 'Invite teammates by link',
            'Slow dashboard query', 'Keyboard shortcuts for the board', 'Export tasks to CSV',
            'Mobile layout for task details', 'Rate-limit public endpoints', 'Accessibility audit',
            'Due date reminders', 'Archive finished projects', 'Typo on pricing page',
            'Drag and drop between columns', 'Avatar upload', 'Weekly progress report',
        ]);

        foreach ($projects as $data) {
            $project = Project::factory()->create([...$data, 'owner_id' => $owner->id]);
            $project->members()->syncWithoutDetaching($people->pluck('id')->diff([$owner->id])->values());

            // A spread across the board, assigned to everyone in turn.
            $plan = [
                TaskStatus::Todo->value => 5,
                TaskStatus::InProgress->value => 4,
                TaskStatus::Review->value => 2,
                TaskStatus::Done->value => 6,
            ];

            foreach ($plan as $status => $count) {
                for ($i = 0; $i < $count; $i++) {
                    $task = Task::factory()->create([
                        'project_id' => $project->id,
                        'title' => $titles->random(),
                        'status' => $status,
                        'assignee_id' => $people->random()->id,
                        'reporter_id' => $owner->id,
                        'position' => $i,
                    ]);

                    // Spread creation over the last eight weeks and completions
                    // over the last four, finished 1-14 days after creation,
                    // so velocity and the Reports page have a history.
                    if ($status === TaskStatus::Done->value) {
                        $completedAt = now()->subDays(random_int(0, 27))->subMinutes(random_int(0, 600));
                        $task->forceFill([
                            'completed_at' => $completedAt,
                            'created_at' => $completedAt->copy()->subHours(random_int(24, 14 * 24)),
                        ])->saveQuietly();
                    } else {
                        $task->forceFill(['created_at' => now()->subDays(random_int(0, 55))->subMinutes(random_int(0, 600))])->saveQuietly();
                    }
                }
            }
        }

        $this->command?->info('Demo projects and tasks created ('.$teammates->count().' sample teammates).');
    }
}
