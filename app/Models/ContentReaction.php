<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContentReaction extends Model
{
    protected $fillable = ['content_type', 'content_id', 'user_id', 'reaction_id'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reaction(): BelongsTo
    {
        return $this->belongsTo(Reaction::class);
    }
}
