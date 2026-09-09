<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProgressTrend extends Model
{
    protected $fillable = ['workgroup_id', 'completion_percentage', 'recorded_at'];

    protected function casts(): array
    {
        return ['recorded_at' => 'date'];
    }

    public function workgroup(): BelongsTo
    {
        return $this->belongsTo(Workgroup::class);
    }
}
