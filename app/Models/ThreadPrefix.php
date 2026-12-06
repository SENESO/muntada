<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class ThreadPrefix extends Model
{
    protected $fillable = ['title', 'css_class', 'display_order'];

    public function nodes(): BelongsToMany
    {
        return $this->belongsToMany(Node::class, 'node_prefix', 'prefix_id', 'node_id');
    }
}
