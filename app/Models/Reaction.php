<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Reaction extends Model
{
    protected $fillable = ['title', 'emoji', 'color', 'score', 'active', 'display_order'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    /**
     * One coloured artwork set for every reaction, shipped with the app as SVG
     * files so a reaction renders the same on every device without an emoji font.
     */
    public const ASSETS = [
        'like' => 'like.svg',
        'love' => 'love.svg',
        'haha' => 'haha.svg',
        'wow' => 'wow.svg',
        'sad' => 'sad.svg',
        'angry' => 'angry.svg',
    ];

    public function asset(): ?string
    {
        return self::ASSETS[strtolower(trim((string) $this->title))] ?? null;
    }

    public function assetUrl(): ?string
    {
        return ($file = $this->asset()) ? asset('assets/reactions/'.$file) : null;
    }

    public static function assetUrlFor(string $key): ?string
    {
        return isset(self::ASSETS[$key]) ? asset('assets/reactions/'.self::ASSETS[$key]) : null;
    }
}
