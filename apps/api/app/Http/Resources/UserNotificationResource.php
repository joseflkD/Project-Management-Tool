<?php

namespace App\Http\Resources;

use App\Models\UserNotification;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin UserNotification
 */
class UserNotificationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'read' => $this->read_at !== null,
            'created_at' => $this->created_at?->toIso8601String(),
            // null once they deleted their account
            'actor' => $this->actor ? ['id' => $this->actor->id, 'name' => $this->actor->name] : null,
            'project' => ['id' => $this->project->id, 'name' => $this->project->name],
            'task' => $this->task ? ['id' => $this->task->id, 'title' => $this->task->title] : null,
        ];
    }
}
