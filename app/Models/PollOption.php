<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PollOption extends Model
{
    protected $fillable = ['poll_id', 'option_text', 'vote_count', 'display_order'];

    public function votes(): HasMany
    {
        return $this->hasMany(PollVote::class);
    }
}
