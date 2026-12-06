<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WarningDefinition extends Model
{
    protected $fillable = ['title', 'points_default', 'expiry_days', 'is_enabled'];

    protected function casts(): array
    {
        return ['is_enabled' => 'boolean'];
    }
}
