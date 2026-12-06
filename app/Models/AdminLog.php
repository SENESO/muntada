<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdminLog extends Model
{
    protected $fillable = ['user_id', 'username', 'action', 'target_type', 'target_id', 'description', 'ip_address'];

    public static function record(string $action, string $description, ?string $targetType = null, ?int $targetId = null): void
    {
        $user = auth()->user();
        if (! $user) {
            return;
        }

        static::create([
            'user_id' => $user->id,
            'username' => $user->username,
            'action' => $action,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'description' => mb_substr($description, 0, 255),
            'ip_address' => request()->ip(),
        ]);
    }
}
