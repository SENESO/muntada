<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Ban extends Model
{
    protected $fillable = ['user_id', 'banned_by_user_id', 'reason', 'end_at', 'triggered'];

    protected function casts(): array
    {
        return ['end_at' => 'datetime', 'triggered' => 'boolean'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
