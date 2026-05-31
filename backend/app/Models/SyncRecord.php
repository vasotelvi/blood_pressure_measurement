<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SyncRecord extends Model
{
    public $incrementing = false;
    protected $keyType = 'string';
    
    protected $fillable = [
        'id', 'cloud_id', 'encrypted_payload', 'is_deleted', 'client_updated_at'
    ];

    protected $casts = [
        'is_deleted' => 'boolean',
        'client_updated_at' => 'datetime',
    ];
}
