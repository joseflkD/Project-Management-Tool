<?php

namespace App\Http\Resources;

use App\Enums\ProjectStatus;
use App\Enums\TaskStatus;
use App\Models\Activity;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Arr;

/**
 * @mixin Activity
 */
class ActivityResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $properties = $this->properties ?? [];
        $task = $properties['task'] ?? null;

        return [
            'id' => $this->id,
            'type' => $this->type,
            'created_at' => $this->created_at->toIso8601String(),
            'user' => $this->user ? ['id' => $this->user->id, 'name' => $this->user->name] : null,
            'project' => ['id' => $this->project->id, 'name' => $this->project->name, 'key' => $this->project->key],
            // id is null once the task is deleted
            'task' => $task ? ['id' => $this->task_id, 'code' => $task['code'], 'title' => $task['title']] : null,
            'details' => $this->details(Arr::except($properties, 'task')),
        ];
    }

    /**
     * The entry's properties, with labels added for statuses.
     *
     * @param  array<string, mixed>  $details
     * @return array<string, mixed>
     */
    private function details(array $details): array
    {
        if ($this->type === 'task.status_changed') {
            foreach (['from', 'to'] as $key) {
                $details["{$key}_label"] = TaskStatus::tryFrom((string) ($details[$key] ?? ''))?->getLabel();
            }
        }

        if (isset($details['status'])) {
            foreach (['from', 'to'] as $key) {
                $details['status']["{$key}_label"] = ProjectStatus::tryFrom((string) ($details['status'][$key] ?? ''))?->getLabel();
            }
        }

        return $details;
    }
}
