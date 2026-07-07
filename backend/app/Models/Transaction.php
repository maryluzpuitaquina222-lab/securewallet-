<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    protected $fillable = [
        'uuid',
        'sender_wallet_id',
        'receiver_wallet_id',
        'type',
        'amount',
        'description',
        'status',
        'result_balance',
        'expires_at',
        'idempotency_key',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
    ];
}