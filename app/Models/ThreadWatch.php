<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ThreadWatch extends Model
{
    protected $table = 'thread_watch';
    protected $fillable = ['thread_id', 'user_id', 'email_notify'];

    protected function casts(): array
    {
        return ['email_notify' => 'boolean'];
    }

    public function thread(): BelongsTo
    {
        return $this->belongsTo(Thread::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
