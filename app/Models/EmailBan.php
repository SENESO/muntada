<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmailBan extends Model
{
    protected $fillable = ['pattern', 'reason'];
}
