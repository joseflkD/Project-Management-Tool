<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One step in a task's checklist. Anyone who can change the task can add,
 * tick, rename, reorder and remove its steps.
 */
class ChecklistItem extends Model
{
    public const MAX_PER_TASK = 50;

    public const MAX_LENGTH = 300;

    protected $fillable = ['task_id', 'body', 'done', 'position'];

    protected $attributes = ['done' => false];

    protected function casts(): array
    {
        return ['done' => 'boolean'];
    }

    /**
     * @return BelongsTo<Task, $this>
     */
    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }
}
