<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProfilePostComment extends Model
{
    protected $fillable = ['profile_post_id', 'user_id', 'username', 'message', 'message_state', 'edited_at'];

    protected function casts(): array
    {
        return ['edited_at' => 'datetime'];
    }

    public function profilePost(): BelongsTo
    {
        return $this->belongsTo(ProfilePost::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reactions(): HasMany
    {
        return $this->hasMany(ContentReaction::class, 'content_id')
            ->where('content_type', 'profile_post_comment');
    }
}
