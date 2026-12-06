<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConversationRecipient extends Model
{
    protected $fillable = [
        'conversation_id', 'user_id', 'recipient_state', 'is_starred', 'last_read_at',
    ];

    protected function casts(): array
    {
        return ['is_starred' => 'boolean', 'last_read_at' => 'datetime'];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
