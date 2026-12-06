<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Post extends Model
{
    protected $fillable = [
        'thread_id', 'user_id', 'username', 'position', 'message', 'message_state',
        'attach_count', 'reaction_count', 'ip_address', 'last_edited_at', 'last_edit_user_id',
    ];

    protected function casts(): array
    {
        return ['last_edited_at' => 'datetime'];
    }

    public function thread(): BelongsTo
    {
        return $this->belongsTo(Thread::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reactions(): HasMany
    {
        return $this->hasMany(ContentReaction::class, 'content_id')->where('content_type', 'post');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(Attachment::class, 'content_id')->where('content_type', 'post');
    }

    public function edits(): HasMany
    {
        return $this->hasMany(PostEdit::class);
    }

    public function url(): string
    {
        $perPage = 10;
        $page = intdiv($this->position, $perPage) + 1;

        return $this->thread->url($page > 1 ? ['page' => $page] : []).'#post-'.$this->id;
    }
}
