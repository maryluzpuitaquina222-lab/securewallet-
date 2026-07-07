<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

#[Fillable([
    'uuid',
    'full_name',
    'ci',
    'phone',
    'email',
    'password',
    'is_blocked',
    'blocked_until',
    'failed_attempts',
    'totp_secret',
    'mfa_enabled',
])]
#[Hidden([
    'password',
    'remember_token',
    'totp_secret',
])]
class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles;

    public function wallet()
    {
        return $this->hasOne(Wallet::class);
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_blocked' => 'boolean',
            'blocked_until' => 'datetime',
            'mfa_enabled' => 'boolean',
        ];
    }
}