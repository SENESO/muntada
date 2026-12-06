<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Conversation extends Model
{
    protected $fillable = [
        'title', 'user_id', 'username', 'reply_count', 'first_message_id', 'last_message_id',
        'last_message_at', 'last_message_user_id', 'last_message_username', 'open_invite',
    ];

    protected function casts(): array
    {
        return ['last_message_at' => 'datetime', 'open_invite' => 'boolean'];
    }

    public function starter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function recipients(): HasMany
    {
        return $this->hasMany(ConversationRecipient::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ConversationMessage::class);
    }
}
