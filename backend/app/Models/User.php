<?php

namespace App\Models;

use App\Notifications\ResetPasswordEmail;
use App\Notifications\VerifyEmailMessage;
use App\Support\Mailer;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'phone', 'password'])] // role and status are never mass-assigned (set by admins only, B3)
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /** Roles (DEC-015, DEC-016, DEC-028). Abilities are defined in App\Providers\AuthServiceProvider (B3). */
    public const ROLES = ['super_admin', 'admin', 'agent', 'client'];

    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    /** Super admin or Admin (both run the admin dashboard). */
    public function isAdmin(): bool
    {
        return in_array($this->role, ['super_admin', 'admin'], true);
    }

    public function isAgent(): bool
    {
        return $this->role === 'agent';
    }

    public function isClient(): bool
    {
        return $this->role === 'client';
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    /** Public details of an approved agent (B4). */
    public function agentProfile(): HasOne
    {
        return $this->hasOne(AgentProfile::class);
    }

    /** Which agent details show on the website (DEC-019). */
    public function agentDisplay(): HasOne
    {
        return $this->hasOne(AgentDisplaySetting::class);
    }

    /** Password reset and verification go through the safe, queued sender (B12, fixes K-005). */
    public function sendPasswordResetNotification($token): void
    {
        Mailer::send($this, new ResetPasswordEmail($token));
    }

    public function sendEmailVerificationNotification(): void
    {
        Mailer::send($this, new VerifyEmailMessage);
    }
}
