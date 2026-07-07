<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use HasUuids;

class RefreshToken extends Model
{
   
    protected $fillable = [
        'uuid',
        'user_id',
        'token_hash',
        'family_id',
        'revoked',
        'expires_at',
    ];

    protected $casts = [
        'revoked' => 'boolean',
        'expires_at' => 'datetime',
    ];
}