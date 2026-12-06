<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Thread extends Model
{
    protected $fillable = [
        'node_id', 'prefix_id', 'user_id', 'username', 'title', 'slug',
        'discussion_state', 'discussion_open', 'sticky', 'view_count', 'reply_count',
        'first_post_id', 'last_post_id', 'last_post_at', 'last_post_user_id', 'last_post_username',
    ];

    protected function casts(): array
    {
        return [
            'discussion_open' => 'boolean',
            'sticky' => 'boolean',
            'last_post_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Thread $thread) {
            $thread->slug = Str::slug($thread->title) ?: 'thread';
        });
    }

    public function node(): BelongsTo
    {
        return $this->belongsTo(Node::class);
    }

    public function prefix(): BelongsTo
    {
        return $this->belongsTo(ThreadPrefix::class, 'prefix_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    public function poll(): HasOne
    {
        return $this->hasOne(Poll::class);
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'content_tags', 'content_id', 'tag_id')
            ->wherePivot('content_type', 'thread');
    }

    public function watchers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'thread_watch')->withPivot('email_notify')->withTimestamps();
    }

    public function url(array $extra = []): string
    {
        return route('threads.show', array_merge(['thread' => $this->id, 'slug' => $this->slug], $extra));
    }
}
