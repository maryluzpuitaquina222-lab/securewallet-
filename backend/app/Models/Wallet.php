<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use HasUuids;

class Wallet extends Model
{
    protected $fillable = [
        'uuid',
        'user_id',
        'balance',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}