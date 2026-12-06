<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReportComment extends Model
{
    protected $fillable = ['report_id', 'user_id', 'username', 'message', 'state_change'];

    public function report(): BelongsTo
    {
        return $this->belongsTo(Report::class);
    }
}
