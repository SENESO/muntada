<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NodePermissionEntry extends Model
{
    protected $fillable = ['node_id', 'permission_id', 'group_key', 'group_value', 'permission_value', 'int_value'];
}
