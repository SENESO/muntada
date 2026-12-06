<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Poll extends Model
{
    protected $fillable = [
        'thread_id', 'question', 'max_votes', 'public_votes', 'change_vote',
        'closed', 'closes_at', 'voter_count',
    ];

    protected function casts(): array
    {
        return [
            'public_votes' => 'boolean', 'change_vote' => 'boolean',
            'closed' => 'boolean', 'closes_at' => 'datetime',
        ];
    }

    public function thread(): BelongsTo
    {
        return $this->belongsTo(Thread::class);
    }

    public function options(): HasMany
    {
        return $this->hasMany(PollOption::class)->orderBy('display_order');
    }

    public function votes(): HasMany
    {
        return $this->hasMany(PollVote::class, 'poll_option_id');
    }

    public function isOpen(): bool
    {
        return ! $this->closed && (! $this->closes_at || $this->closes_at->isFuture());
    }
}
