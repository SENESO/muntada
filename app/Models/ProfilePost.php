<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProfilePost extends Model
{
    protected $fillable = ['profile_user_id', 'user_id', 'username', 'message', 'message_state', 'comment_count', 'edited_at'];

    protected function casts(): array
    {
        return ['edited_at' => 'datetime'];
    }

    public function profileUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'profile_user_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(ProfilePostComment::class);
    }

    public function reactions(): HasMany
    {
        return $this->hasMany(ContentReaction::class, 'content_id')
            ->where('content_type', 'profile_post');
    }
}
