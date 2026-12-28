<?php

namespace App\Http\Resources;

use App\Models\TaskAttachment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\URL;

/**
 * @mixin TaskAttachment
 */
class TaskAttachmentResource extends JsonResource
{
    protected string $route = 'attachments.show';

    protected string $parameter = 'attachment';

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        // Links work without the API token (so they can go in <img src> and
        // download links) and run out after 1–2 hours. They stay the same
        // within the hour, so the browser can cache the images.
        $expires = now()->addHours(2)->startOfHour();
        $link = fn (array $extra = []) => URL::temporarySignedRoute($this->route, $expires, [$this->parameter => $this->id, ...$extra]);

        return [
            'id' => $this->id,
            'name' => $this->name,
            'mime' => $this->mime,
            'size' => $this->size,
            'is_image' => $this->isImage(),
            'url' => $link(),
            'download_url' => $link(['download' => 1]),
            'user' => $this->whenLoaded('user', fn () => $this->user ? ['id' => $this->user->id, 'name' => $this->user->name] : null),
            'created_at' => $this->created_at?->toIso8601String(),
            'can' => ['delete' => $this->canDelete($request)],
        ];
    }

    protected function canDelete(Request $request): bool
    {
        return (bool) $request->user()?->can('delete', $this->resource);
    }
}
