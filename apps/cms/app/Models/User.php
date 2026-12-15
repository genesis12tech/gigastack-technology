<?php

namespace App\Models;

use App\Domain\Identity\Enums\Role;
use App\Domain\Identity\Enums\ThemePreference;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

/**
 * A CMS user. Disabled users cannot sign in; there is no self-service registration or reset. A changed
 * email address is sent a verification link (MustVerifyEmail); signing in does not wait for it.
 *
 * @property Carbon|null $disabled_at
 * @property Carbon|null $last_sign_in_at
 * @property Carbon|null $invited_at
 * @property int|null $invited_by
 * @property Carbon|null $invite_accepted_at
 * @property ThemePreference|null $theme
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'disabled_at' => 'datetime',
            'last_sign_in_at' => 'datetime',
            'invited_at' => 'datetime',
            'invite_accepted_at' => 'datetime',
            'theme' => ThemePreference::class,
            'password' => 'hashed',
        ];
    }

    /**
     * The user's CMS role. Each user holds exactly one (reference/cms user form: one Role radio).
     */
    public function cmsRole(): ?Role
    {
        $name = $this->getRoleNames()->first();

        return $name === null ? null : Role::tryFrom($name);
    }

    /**
     * The avatar letters on the sidebar role card: first and last initials ("Priya Ghosh" -> "PG",
     * "Stephanie" -> "S").
     */
    public function initials(): string
    {
        $names = preg_split('/\s+/', trim($this->name), -1, PREG_SPLIT_NO_EMPTY) ?: [''];
        $first = $names[0];
        $last = count($names) > 1 ? $names[count($names) - 1] : '';

        return mb_strtoupper(mb_substr($first, 0, 1).mb_substr($last, 0, 1));
    }

    /**
     * Invited and not yet accepted: listed as Invited, and adding the same email sends a fresh invite.
     */
    public function invitePending(): bool
    {
        return $this->invited_at !== null && $this->invite_accepted_at === null;
    }

    /**
     * The first word of the user's name, for greetings.
     */
    public function firstName(): string
    {
        return strtok(trim($this->name), " \t") ?: $this->name;
    }
}
