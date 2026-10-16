<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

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
        'requires_proof',
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'datetime',
            'actual_hours' => 'decimal:2',
            'completion_percentage' => 'integer',
            'contribution_score' => 'decimal:2',
            'requires_proof' => 'boolean',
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

    public function submissions(): HasMany
    {
        return $this->hasMany(TaskSubmission::class)->latest('id');
    }

    public function latestSubmission(): HasOne
    {
        return $this->hasOne(TaskSubmission::class)->latestOfMany();
    }

    public function comments(): HasMany
    {
        return $this->hasMany(TaskComment::class)->oldest('id');
    }

    public function hasApprovedSubmission(): bool
    {
        return $this->submissions()->where('status', TaskSubmission::STATUS_APPROVED)->exists();
    }
}
