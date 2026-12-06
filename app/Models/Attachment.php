<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attachment extends Model
{
    protected $fillable = [
        'user_id', 'content_type', 'content_id', 'temp_hash', 'filename', 'stored_path',
        'mime', 'size', 'width', 'height', 'is_image', 'view_count',
    ];

    protected function casts(): array
    {
        return ['is_image' => 'boolean'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function url(): string
    {
        return route('attachments.show', ['attachment' => $this->id, 'filename' => $this->filename]);
    }

    public function thumbnailUrl(): string
    {
        return route('attachments.show', ['attachment' => $this->id, 'filename' => $this->filename, 'thumb' => 1]);
    }
}
