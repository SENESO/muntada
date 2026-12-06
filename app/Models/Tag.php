<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tag extends Model
{
    protected $fillable = ['tag', 'use_count', 'permanent'];

    protected function casts(): array
    {
        return ['permanent' => 'boolean'];
    }
}
