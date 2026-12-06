<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NodeWatch extends Model
{
    protected $table = 'node_watch';
    protected $fillable = ['node_id', 'user_id', 'email_notify', 'include_children'];

    protected function casts(): array
    {
        return ['email_notify' => 'boolean', 'include_children' => 'boolean'];
    }

    public function node(): BelongsTo
    {
        return $this->belongsTo(Node::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
