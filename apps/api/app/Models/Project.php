<?php

namespace App\Models;

use App\Enums\ProjectStatus;
use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'key', 'description', 'status', 'owner_id', 'start_date', 'due_date'])]
class Project extends Model
{
    /** @use HasFactory<ProjectFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'active',
        'task_counter' => 0,
    ];

    protected static function booted(): void
    {
        static::saving(function (Project $project) {
            $project->key = strtoupper(trim((string) $project->key));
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
}
