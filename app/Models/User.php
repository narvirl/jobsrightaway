<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    public const ADMIN_ROLE = 'admin';

    public const DISABLED_MESSAGE = 'This account has been disabled. Contact support if you think this is a mistake.';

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
            'disabled_at' => 'datetime',
        ];
    }

    /**
     * Website visitors share this table, so only admins may open the Filament panel.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->isAdmin() && ! $this->isDisabled();
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(self::ADMIN_ROLE);
    }

    public function isDisabled(): bool
    {
        return $this->disabled_at !== null;
    }

    /**
     * Block sign-in; the user is signed out on their next request.
     */
    public function disable(): void
    {
        $this->forceFill(['disabled_at' => now()])->save();
    }

    public function enable(): void
    {
        $this->forceFill(['disabled_at' => null])->save();
    }

    /**
     * @return HasOne<JobProfile, $this>
     */
    public function profile(): HasOne
    {
        return $this->hasOne(JobProfile::class)->latestOfMany();
    }

    /**
     * Jobs this user posted as an employer.
     *
     * @return HasMany<JobListing, $this>
     */
    public function jobPosts(): HasMany
    {
        return $this->hasMany(JobListing::class);
    }

    /**
     * @return BelongsToMany<JobListing, $this>
     */
    public function savedJobs(): BelongsToMany
    {
        return $this->belongsToMany(JobListing::class, 'saved_jobs')->withTimestamps();
    }

    /**
     * IDs of saved jobs, memoised per request for the header badge and heart buttons.
     *
     * @return list<int>
     */
    public function savedJobIds(): array
    {
        return once(fn () => $this->savedJobs()->pluck('job_listings.id')->all());
    }

    /**
     * @return HasMany<JobClick, $this>
     */
    public function jobClicks(): HasMany
    {
        return $this->hasMany(JobClick::class);
    }

    public function initials(): string
    {
        return collect(explode(' ', trim($this->name)))->filter()->map(fn (string $part) => mb_substr($part, 0, 1))->take(2)->implode('') ?: '?';
    }
}
