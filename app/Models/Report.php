<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Report extends Model
{
    protected $fillable = [
        'content_type', 'content_id', 'content_user_id', 'content_username',
        'assigned_user_id', 'report_state', 'comment_count', 'last_update_at',
    ];

    protected function casts(): array
    {
        return ['last_update_at' => 'datetime'];
    }

    public function comments(): HasMany
    {
        return $this->hasMany(ReportComment::class);
    }

    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }
}
