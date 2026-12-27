<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * An emailed invitation to join a project. The link carries a random
 * token; only its hash is searchable, and the token itself is stored
 * encrypted so the project owner can copy the link again.
 *
 * @property string $token
 */
class ProjectInvitation extends Model
{
    public const LIFETIME_DAYS = 14;

    protected $fillable = ['project_id', 'email', 'role', 'invited_by_id'];

    protected $hidden = ['token', 'token_hash'];

    /** @var array<string, mixed> */
    protected $attributes = ['role' => 'member'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'token' => 'encrypted',
            'expires_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function invitedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by_id');
    }

    /**
     * Give the invitation a new secret and a new expiry, which also
     * makes any earlier link stop working. Doesn't save.
     */
    public function refreshToken(): static
    {
        $token = Str::random(48);
        $this->token = $token;
        $this->token_hash = self::hash($token);
        $this->expires_at = now()->addDays(self::LIFETIME_DAYS);

        return $this;
    }

    public static function findByToken(string $token): ?self
    {
        return self::where('token_hash', self::hash($token))->first();
    }

    public static function hash(string $token): string
    {
        return hash('sha256', $token);
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    /** The web app page that accepts it. */
    public function url(): string
    {
        return rtrim((string) config('app.frontend_url'), '/').'/invite/'.$this->token;
    }
}
