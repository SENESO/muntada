<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DailyStat extends Model
{
    protected $primaryKey = 'stat_date';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['stat_date', 'counters'];

    protected function casts(): array
    {
        return ['counters' => 'array'];
    }

    public static function bump(string $counter, int $amount = 1): void
    {
        $date = now()->toDateString();
        $row = static::firstOrCreate(['stat_date' => $date], ['counters' => []]);
        $counters = $row->counters ?? [];
        $counters[$counter] = ($counters[$counter] ?? 0) + $amount;
        $row->counters = $counters;
        $row->save();
    }
}
