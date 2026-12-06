<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'username', 'email', 'password', 'user_state', 'is_admin', 'is_staff',
        'primary_group_id', 'is_banned', 'avatar_path', 'cover_path', 'custom_title', 'signature',
        'about', 'location', 'website', 'message_count', 'reaction_score',
        'warning_points', 'alert_optouts', 'show_online', 'profile_post_privacy', 'timezone', 'last_activity_at',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'is_staff' => 'boolean',
            'is_banned' => 'boolean',
            'show_online' => 'boolean',
            'alert_optouts' => 'array',
            'last_activity_at' => 'datetime',
            'two_factor_secret' => 'encrypted',
            'two_factor_enabled_at' => 'datetime',
            'two_factor_recovery_codes' => 'array',
        ];
    }

    public function hasTwoFactor(): bool
    {
        return filled($this->two_factor_secret) && $this->two_factor_enabled_at !== null;
    }

    public function twoFactorDevices(): HasMany
    {
        return $this->hasMany(\App\Models\TwoFactorDevice::class);
    }

    public function loginRecords(): HasMany
    {
        return $this->hasMany(\App\Models\LoginRecord::class)->latest('created_at');
    }

    public function primaryGroup(): BelongsTo
    {
        return $this->belongsTo(UserGroup::class, 'primary_group_id');
    }

    public function groups(): BelongsToMany
    {
        return $this->belongsToMany(UserGroup::class, 'user_group_user');
    }

    public function threads(): HasMany
    {
        return $this->hasMany(Thread::class);
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    public function alerts(): HasMany
    {
        return $this->hasMany(Alert::class);
    }

    public function following(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_follow', 'user_id', 'follow_user_id')
            ->withTimestamps();
    }

    public function followers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_follow', 'follow_user_id', 'user_id')
            ->withTimestamps();
    }

    public function ignoredUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_ignored', 'user_id', 'ignored_user_id')
            ->withTimestamps();
    }

    public function warnings(): HasMany
    {
        return $this->hasMany(Warning::class);
    }

    public function ban()
    {
        return $this->hasOne(Ban::class);
    }

    /** Memoised for the lifetime of this model instance, never shared between users. */
    protected ?array $groupIdsCache = null;

    public function groupIds(): array
    {
        if ($this->groupIdsCache === null) {
            $ids = $this->relationLoaded('groups')
                ? $this->groups->pluck('id')->all()
                : $this->groups()->pluck('user_groups.id')->all();

            if ($this->primary_group_id) {
                $ids[] = $this->primary_group_id;
            }

            $this->groupIdsCache = array_values(array_unique($ids));
        }

        return $this->groupIdsCache;
    }

    /** Drop the memoised group list after the user's groups change. */
    public function forgetGroupIds(): void
    {
        $this->groupIdsCache = null;
    }

    public function refresh()
    {
        $this->groupIdsCache = null;

        return parent::refresh();
    }

    public function coverUrl(): ?string
    {
        return $this->cover_path ? route('covers.show', ['user' => $this->id]).'?v='.substr(md5($this->cover_path), 0, 8) : null;
    }

    public function avatarUrl(): string
    {
        if ($this->avatar_path) {
            return route('avatar.show', ['user' => $this->id]);
        }

        return route('avatar.initial', ['user' => $this->id]);
    }

    public function displayTitle(): string
    {
        if ($this->custom_title) {
            return $this->custom_title;
        }
        $group = $this->primaryGroup;
        if ($group && $group->user_title) {
            return $group->user_title;
        }

        return $this->message_count >= 100 ? 'Well-known member' : ($this->message_count >= 25 ? 'Active member' : 'Member');
    }
}
