<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContentTag extends Model
{
    protected $fillable = ['tag_id', 'content_type', 'content_id'];
}
