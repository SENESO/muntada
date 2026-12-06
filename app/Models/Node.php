<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Node extends Model
{
    protected $fillable = [
        'parent_id', 'node_type', 'title', 'slug', 'description', 'link_url',
        'display_order', 'depth', 'private_node', 'moderate_threads', 'moderate_posts',
        'thread_count', 'message_count', 'last_thread_id', 'last_thread_title',
        'last_post_at', 'last_post_user_id', 'last_post_username',
    ];

    protected function casts(): array
    {
        return [
            'private_node' => 'boolean',
            'moderate_threads' => 'boolean',
            'moderate_posts' => 'boolean',
            'last_post_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Node $node) {
            $node->slug = Str::slug($node->title) ?: 'node';
            $node->depth = $node->parent_id ? (int) (Node::find($node->parent_id)?->depth ?? 0) + 1 : 0;
        });
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Node::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Node::class, 'parent_id')->orderBy('display_order');
    }

    public function threads(): HasMany
    {
        return $this->hasMany(Thread::class);
    }

    public function prefixes(): BelongsToMany
    {
        return $this->belongsToMany(ThreadPrefix::class, 'node_prefix', 'node_id', 'prefix_id');
    }

    public function url(): string
    {
        if ($this->node_type === 'link') {
            return $this->link_url ?: '#';
        }

        return route('forums.show', ['node' => $this->id, 'slug' => $this->slug]);
    }
}
