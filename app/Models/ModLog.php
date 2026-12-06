<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ModLog extends Model
{
    protected $fillable = ['user_id', 'username', 'action', 'content_type', 'content_id', 'description'];
}
