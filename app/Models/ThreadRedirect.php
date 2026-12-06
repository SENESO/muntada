<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ThreadRedirect extends Model
{
    protected $fillable = ['thread_id', 'node_id', 'expires_at'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime'];
    }
}
