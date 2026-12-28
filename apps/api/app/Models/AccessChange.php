<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A change to what someone can get to, and who made it, for the Users page.
 *
 * Types and their properties:
 * - invited, invited_again, joined
 * - role_changed: role ("admin" or "member")
 * - customers_changed: access ("none", "view" or "edit")
 * - deactivated, reactivated
 * - password_reset_sent
 * - project_added, project_role_changed: project (its name), role
 * - project_removed: project
 *
 * @property array<string, mixed>|null $properties
 */
class AccessChange extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'actor_id', 'type', 'properties'];

    /**
     * @param  array<string, mixed>  $properties
     */
    public static function record(?User $actor, User $user, string $type, array $properties = []): self
    {
        return static::create([
            'user_id' => $user->id,
            'actor_id' => $actor?->id,
            'type' => $type,
            'properties' => $properties ?: null,
        ]);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['properties' => 'array'];
    }
}
