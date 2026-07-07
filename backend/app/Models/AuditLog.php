<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    protected $fillable = [
        'uuid',
        'user_id',
        'action',
        'ip_address',
        'user_agent',
        'ip_info',
        'data',
    ];

    protected $casts = [
        'ip_info' => 'array',
        'data' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}