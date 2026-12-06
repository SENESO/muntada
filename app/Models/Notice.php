<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Notice extends Model
{
    protected $fillable = ['title', 'message', 'active', 'display_order'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }
}
