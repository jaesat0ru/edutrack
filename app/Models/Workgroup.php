<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Workgroup extends Model
{
    protected $fillable = [
        'subject_id',
        'course_class_id',
        'lecturer_id',
        'team_leader_id',
        'name',
        'final_report_id',
        'finalized_at',
    ];

    protected function casts(): array
    {
        return [
            'finalized_at' => 'datetime',
        ];
    }

    /** Groups without a class are shown under this label. */
    public const NO_CLASS = 'No class';

    public function classLabel(): string
    {
        return $this->courseClass?->name ?: self::NO_CLASS;
    }

    /**
     * Unique, sorted class labels: "SWE 2" before "SWE 10", "No class" last.
     *
     * @param  \Illuminate\Support\Collection<int, string>  $labels
     * @return \Illuminate\Support\Collection<int, string>
     */
    public static function sortClassLabels($labels)
    {
        return $labels->unique()
            ->sort(fn (string $a, string $b): int => [$a === self::NO_CLASS, strnatcasecmp($a, $b)] <=> [$b === self::NO_CLASS, 0])
            ->values();
    }

    public function courseClass(): BelongsTo
    {
        return $this->belongsTo(CourseClass::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function lecturer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'lecturer_id');
    }

    public function teamLeader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'team_leader_id');
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'workgroup_user');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class);
    }

    public function progressTrends(): HasMany
    {
        return $this->hasMany(ProgressTrend::class);
    }

    public function finalReport(): BelongsTo
    {
        return $this->belongsTo(Report::class, 'final_report_id');
    }

    /**
     * The team leader is decided per workgroup, whatever the student's account role is.
     */
    public function isLedBy(User $user): bool
    {
        return $this->team_leader_id !== null && (int) $this->team_leader_id === (int) $user->id;
    }

    /**
     * Leader plus members, without duplicates.
     *
     * @return \Illuminate\Support\Collection<int, User>
     */
    public function everyone(): \Illuminate\Support\Collection
    {
        return $this->members->concat([$this->teamLeader])->filter()->unique('id')->values();
    }

    public function isFinalized(): bool
    {
        return $this->finalized_at !== null;
    }
}
