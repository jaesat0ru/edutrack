<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A class of a subject, e.g. "SWE 5" in WAD201. The admin manages classes;
 * workgroups belong to a class.
 */
class CourseClass extends Model
{
    protected $fillable = ['subject_id', 'name', 'lecturer_id'];

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function lecturer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'lecturer_id');
    }

    public function workgroups(): HasMany
    {
        return $this->hasMany(Workgroup::class);
    }

    /** Classes a lecturer teaches, or that hold one of their workgroups. */
    public function scopeVisibleTo(Builder $query, User $lecturer): Builder
    {
        return $query->where(function (Builder $query) use ($lecturer): void {
            $query->where('lecturer_id', $lecturer->id)
                ->orWhereHas('workgroups', fn (Builder $groups) => $groups->where('lecturer_id', $lecturer->id));
        });
    }
}
