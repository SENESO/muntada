<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Promotion extends Model
{
    protected $fillable = [
        'title', 'is_enabled', 'from_group_id', 'to_group_id',
        'min_messages', 'min_reaction_score', 'min_days_registered',
        'require_no_warnings', 'applied_count',
    ];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'require_no_warnings' => 'boolean',
        ];
    }

    public function fromGroup()
    {
        return $this->belongsTo(UserGroup::class, 'from_group_id');
    }

    public function toGroup()
    {
        return $this->belongsTo(UserGroup::class, 'to_group_id');
    }

    public function matches(User $user): bool
    {
        if (! $this->is_enabled) {
            return false;
        }

        if ($this->from_group_id && (int) $user->primary_group_id !== (int) $this->from_group_id) {
            return false;
        }

        if ((int) $user->primary_group_id === (int) $this->to_group_id) {
            return false;
        }

        if ($user->message_count < $this->min_messages) {
            return false;
        }

        if ($user->reaction_score < $this->min_reaction_score) {
            return false;
        }

        if ($this->min_days_registered > 0 && $user->created_at && $user->created_at->gt(now()->subDays($this->min_days_registered))) {
            return false;
        }

        if ($this->require_no_warnings && $user->warning_points > 0) {
            return false;
        }

        return true;
    }
}
