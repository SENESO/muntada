<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Option extends Model
{
    protected $primaryKey = 'option_key';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['option_key', 'option_value'];

    protected function casts(): array
    {
        return ['option_value' => 'array'];
    }

    public static function getValue(string $key, mixed $default = null): mixed
    {
        $row = static::find($key);

        return $row ? $row->option_value : $default;
    }

    public static function put(string $key, mixed $value): void
    {
        static::updateOrCreate(['option_key' => $key], ['option_value' => $value]);
        \Illuminate\Support\Facades\Cache::forget('options:all');
    }
}
