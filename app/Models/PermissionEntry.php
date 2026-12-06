<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PermissionEntry extends Model
{
    protected $fillable = ['permission_id', 'group_key', 'group_value', 'permission_value', 'int_value'];
}
