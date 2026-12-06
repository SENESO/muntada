<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TrophyAward extends Model
{
    protected $fillable = ['trophy_id', 'user_id', 'awarded_at'];

    protected function casts(): array
    {
        return ['awarded_at' => 'datetime'];
    }

    public function trophy()
    {
        return $this->belongsTo(Trophy::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
