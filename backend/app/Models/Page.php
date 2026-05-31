<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Page extends Model
{
    protected $fillable = [
        'slug',
        'title_ua',
        'title_ru',
        'title_en',
        'content_ua',
        'content_ru',
        'content_en',
    ];
    //
}
