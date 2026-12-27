<?php

namespace App\Models;

use App\Enums\ProjectStatus;
use App\Enums\TaskStatus;
use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

#[Fillable(['name', 'key', 'description', 'color', 'status', 'owner_id', 'start_date', 'due_date'])]
class Project extends Model
{
    /** @use HasFactory<ProjectFactory> */
    use HasFactory;

    /** Lane colors, in the order they're handed out. The web app has the light and dark shades. */
    public const COLORS = ['amber', 'blue', 'coral', 'green', 'violet', 'teal', 'pink', 'sand'];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'active',
        'task_counter' => 0,
    ];

    protected static function booted(): void
    {
        static::creating(function (Project $project) {
            $project->color ??= static::suggestColor($project->owner_id);
        });

        static::saving(function (Project $project) {
            $project->key = strtoupper(trim((string) $project->key));
        });

        // Its tasks (and their attachment rows) go with it in the database;
        // this removes the attachment files.
        static::deleted(function (Project $project) {
            Storage::disk(TaskAttachment::DISK)->deleteDirectory("projects/{$project->id}");
        });

        // The owner is always a member.
        static::created(function (Project $project) {
            if ($project->owner_id) {
                $project->members()->syncWithoutDetaching([$project->owner_id => ['role' => 'owner']]);
            }
        });
    }

    /**
     * Atomically hand out the next task number for this project.
     * UPDATE … RETURNING works on Postgres and SQLite (3.35+).
     */
    public function nextTaskNumber(): int
    {
        $row = $this->getConnection()->selectOne(
            'update projects set task_counter = task_counter + 1 where id = ? returning task_counter',
            [$this->getKey()],
        );

        return (int) $row->task_counter;
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    /**
     * Pending invitations, newest first.
     *
     * @return HasMany<ProjectInvitation, $this>
     */
    public function invitations(): HasMany
    {
        return $this->hasMany(ProjectInvitation::class)->latest('id');
    }

    /**
     * Load what the project page shows. Pending invitations are only for
     * people who can manage members.
     */
    public function loadForDisplay(?User $viewer): static
    {
        $this->load(['owner', 'members'])->loadTaskCounts();
        if ($viewer?->can('addMember', $this)) {
            $this->load('invitations.invitedBy');
        }

        return $this;
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withPivot('role')->withTimestamps();
    }

    /**
     * @return HasMany<Task, $this>
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    /**
     * A free key for a new project, from its name's initials:
     * "Mobile App" → "MA", "Website" → "WEB". Adds 2, 3… if taken.
     */
    public static function suggestKey(string $name): string
    {
        $words = preg_split('/[^A-Za-z0-9]+/', Str::ascii($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $base = count($words) > 1
            ? implode('', array_map(fn (string $w) => $w[0], array_slice($words, 0, 4)))
            : substr($words[0] ?? '', 0, 3);
        $base = strtoupper(preg_replace('/^[0-9]+/', '', $base) ?: 'PRJ');

        $key = $base;
        for ($n = 2; static::where('key', $key)->exists(); $n++) {
            $key = substr($base, 0, 10 - strlen((string) $n)).$n;
        }

        return $key;
    }

    /**
     * The color the person sees least across their projects, so a new one stands apart.
     */
    public static function suggestColor(?int $userId): string
    {
        $used = static::query()
            ->whereHas('members', fn (Builder $members) => $members->whereKey($userId))
            ->pluck('color')
            ->countBy();

        return collect(self::COLORS)->sortBy(fn (string $color) => $used->get($color, 0))->first();
    }

    public function hasMember(User $user): bool
    {
        return $this->members()->whereKey($user->getKey())->exists();
    }

    /** "owner", "member" or "viewer", or null when they're not on it. */
    public function roleOf(User $user): ?string
    {
        $member = $this->relationLoaded('members')
            ? $this->members->find($user->getKey())
            : $this->members()->find($user->getKey());

        return $member?->pivot->role;
    }

    /** On the project, and not only to look at it. */
    public function hasEditor(User $user): bool
    {
        return ! in_array($this->roleOf($user), [null, 'viewer'], true);
    }

    /**
     * Someone's unfinished tasks here go back to nobody.
     */
    public function unassignOpenTasks(User $user): int
    {
        return $this->tasks()->where('assignee_id', $user->id)->where('status', '!=', TaskStatus::Done)->update(['assignee_id' => null]);
    }

    /**
     * Adds tasks_count and done_tasks_count.
     *
     * @param  Builder<Project>  $query
     */
    public function scopeWithTaskCounts(Builder $query): void
    {
        $query->withCount(static::taskCounts());
    }

    /**
     * Load tasks_count and done_tasks_count onto this model.
     */
    public function loadTaskCounts(): static
    {
        return $this->loadCount(static::taskCounts());
    }

    /**
     * @return array<int|string, mixed>
     */
    private static function taskCounts(): array
    {
        return [
            'tasks',
            'tasks as done_tasks_count' => fn (Builder $q) => $q->where('status', TaskStatus::Done),
        ];
    }

    /**
     * The project's activity log.
     *
     * @return HasMany<Activity, $this>
     */
    public function activities(): HasMany
    {
        return $this->hasMany(Activity::class);
    }

    /**
     * Projects the given user is a member of.
     *
     * @param  Builder<Project>  $query
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        $query->whereHas('members', fn (Builder $members) => $members->whereKey($user->getKey()));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ProjectStatus::class,
            'start_date' => 'date',
            'due_date' => 'date',
        ];
    }

    /**
     * @return HasMany<Label, $this>
     */
    public function labels(): HasMany
    {
        return $this->hasMany(Label::class)->orderBy('name');
    }
}
