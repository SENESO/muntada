<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Trophy extends Model
{
    protected $fillable = ['title', 'description', 'points', 'min_messages', 'min_reaction_score', 'is_enabled'];

    protected function casts(): array
    {
        return ['is_enabled' => 'boolean'];
    }

    public function awards()
    {
        return $this->hasMany(TrophyAward::class);
    }

    public function matches(User $user): bool
    {
        return $this->is_enabled
            && $user->message_count >= $this->min_messages
            && $user->reaction_score >= $this->min_reaction_score;
    }
}
