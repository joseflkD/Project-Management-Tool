<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'password', 'is_admin'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /** How long an invitation's link works (config/auth.php has the same in minutes). */
    public const INVITATION_DAYS = 14;

    /**
     * Matches the column default, so new (unsaved or not yet refreshed)
     * models aren't admins either.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_admin' => false,
    ];

    /**
     * Only admins can open the Filament panel at /admin, and not once their
     * account is turned off.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is_admin && ! $this->isDeactivated();
    }

    /**
     * What they can do with customers: "none", "view" or "edit". Admins set
     * it on the Users page, and can always edit themselves.
     */
    public function customerAccess(): string
    {
        return $this->is_admin ? 'edit' : ($this->customer_access ?? 'none');
    }

    /** Invited by an admin and hasn't chosen a password yet. */
    public function isInvited(): bool
    {
        return $this->invited_at !== null;
    }

    public function isDeactivated(): bool
    {
        return $this->deactivated_at !== null;
    }

    /**
     * Admins who can log in.
     *
     * @param  Builder<User>  $query
     */
    public function scopeActiveAdmins(Builder $query): void
    {
        $query->where('is_admin', true)->whereNull('deactivated_at')->whereNull('invited_at');
    }

    /**
     * Projects they can only look at. Admins can change any.
     *
     * @return array<int, int>
     */
    public function viewOnlyProjectIds(): array
    {
        return $this->is_admin ? [] : $this->projects()->wherePivot('role', 'viewer')->pluck('projects.id')->all();
    }

    /**
     * Projects this user is a member of.
     *
     * @return BelongsToMany<Project, $this>
     */
    public function projects(): BelongsToMany
    {
        return $this->belongsToMany(Project::class)->withPivot('role')->withTimestamps();
    }

    /**
     * @return HasMany<Task, $this>
     */
    /**
     * @return HasMany<Project, $this>
     */
    public function ownedProjects(): HasMany
    {
        return $this->hasMany(Project::class, 'owner_id');
    }

    public function assignedTasks(): HasMany
    {
        return $this->hasMany(Task::class, 'assignee_id');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'invited_at' => 'datetime',
            'deactivated_at' => 'datetime',
            'last_active_at' => 'datetime',
        ];
    }
}
