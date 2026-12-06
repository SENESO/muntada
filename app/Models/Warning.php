<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Warning extends Model
{
    protected $fillable = [
        'user_id', 'warned_by_user_id', 'warning_definition_id', 'title', 'points',
        'content_type', 'content_id', 'notes', 'expires_at', 'is_expired',
    ];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime', 'is_expired' => 'boolean'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function warnedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'warned_by_user_id');
    }
}
