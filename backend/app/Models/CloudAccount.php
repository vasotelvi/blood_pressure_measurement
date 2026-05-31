<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CloudAccount extends Model
{
    protected $fillable = [
        'cloud_id',
        'role',
        'premium_expires_at',
        'max_daily_syncs',
        'max_total_records',
        'max_daily_messages',
        'ban_reason',
        'banned_until',
        'ticket_status',
    ];

    protected $casts = [
        'banned_until' => 'datetime',
    ];

    public function records()
    {
        return $this->hasMany(SyncRecord::class, 'cloud_id', 'cloud_id');
    }

    public function supportMessages()
    {
        return $this->hasMany(SupportMessage::class, 'cloud_account_id');
    }
}
