<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Task extends Model
{
    protected $fillable = [
        'workgroup_id',
        'assigned_to',
        'title',
        'description',
        'status',
        'due_date',
        'actual_hours',
        'completion_percentage',
        'contribution_score',
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'datetime',
            'actual_hours' => 'decimal:2',
            'completion_percentage' => 'integer',
            'contribution_score' => 'decimal:2',
        ];
    }

    public function workgroup(): BelongsTo
    {
        return $this->belongsTo(Workgroup::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(TaskActivityLog::class);
    }
}