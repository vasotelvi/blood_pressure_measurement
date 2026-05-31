<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClientRecord extends Model
{
    protected $fillable = [
        'client_user_id',
        'encrypted_payload',
    ];
}
