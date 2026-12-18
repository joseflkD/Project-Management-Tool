<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * A colored label, such as "Design" or "Blocked". Each project has its own
 * (up to MAX_PER_PROJECT), and a task can have up to MAX_PER_TASK of them.
 * The web app turns the color name into its own light and dark shades.
 */
class Label extends Model
{
    public const COLORS = ['gray', 'red', 'orange', 'amber', 'green', 'teal', 'blue', 'violet', 'pink'];

    public const MAX_PER_PROJECT = 50;

    public const MAX_PER_TASK = 10;

    protected $fillable = ['project_id', 'name', 'color'];

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * @return BelongsToMany<Task, $this>
     */
    public function tasks(): BelongsToMany
    {
        return $this->belongsToMany(Task::class);
    }
}
