<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SupportMessage extends Model
{
    use HasFactory;

    protected $fillable = [
        'cloud_account_id',
        'sender_role',
        'message',
    ];

    public function cloudAccount()
    {
        return $this->belongsTo(CloudAccount::class);
    }
}
