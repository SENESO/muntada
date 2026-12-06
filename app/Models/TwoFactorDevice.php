<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A device the member chose to trust, so two-step verification is not asked
 * for again on it until the trust runs out or they revoke it.
 */
class TwoFactorDevice extends Model
{
    protected $fillable = ['user_id', 'token_hash', 'label', 'ip_address', 'expires_at', 'last_used_at'];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'last_used_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function expired(): bool
    {
        return $this->expires_at->isPast();
    }
}
