<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Notifications\ResetPasswordLink;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * A staff member. Public visitors never have an account.
 *
 * "role" and "is_active" are not fillable on purpose: they must be set in code,
 * never from form data.
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token', 'admin_otp_code', 'admin_otp_hash', 'admin_otp_expires_at', 'admin_otp_sent_at', 'admin_otp_attempts'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $attributes = [
        'role' => UserRole::Admin->value,
        'is_active' => true,
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
            'admin_otp_expires_at' => 'datetime',
            'admin_otp_sent_at' => 'datetime',
        ];
    }

    /** @param Builder<self> $query */
    #[Scope]
    protected function superAdmins(Builder $query): void
    {
        $query->where('role', UserRole::SuperAdmin);
    }

    /** True until the person has set a password and logged in for the first time. */
    public function hasNotStarted(): bool
    {
        return $this->last_login_at === null;
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === UserRole::SuperAdmin;
    }

    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        $this->notify(new ResetPasswordLink($token));
    }
}
