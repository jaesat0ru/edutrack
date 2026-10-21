<?php

namespace App\Models;

use App\Repositories\ProgressTrendRepository;
use App\Repositories\ReportRepository;
use App\Repositories\UserRepository;
use App\Repositories\WorkgroupRepository;
use App\Support\DocumentIdRelation;
use App\Support\DocumentQuery;
use Illuminate\Support\Collection;

class Workgroup extends Document
{
    protected array $casts = [
        'created_at' => 'datetime',
        'finalized_at' => 'datetime',
    ];

    protected array $relationMethods = ['courseClass', 'subject', 'lecturer', 'teamLeader', 'members', 'tasks', 'reports', 'progressTrends', 'finalReport'];

    protected array $singleRelations = ['courseClass', 'subject', 'lecturer', 'teamLeader'];

    /** Groups without a class are shown under this label. */
    public const NO_CLASS = 'No class';

    protected static function insertRecord(array $attributes): array
    {
        return app(WorkgroupRepository::class)->create($attributes);
    }

    protected static function findRecord(string $id): ?array
    {
        return app(WorkgroupRepository::class)->find($id);
    }

    protected static function updateRecord(string $id, array $attributes): ?array
    {
        return app(WorkgroupRepository::class)->update($id, $attributes);
    }

    protected static function deleteRecord(string $id): void
    {
        app(WorkgroupRepository::class)->delete($id);
    }

    protected static function allRecords(): array
    {
        return app(WorkgroupRepository::class)->all();
    }

    public static function all(): Collection
    {
        return static::query()->get();
    }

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

    public function courseClass(): DocumentQuery
    {
        return $this->relatedOne(CourseClass::class, 'course_class_id');
    }

    public function subject(): DocumentQuery
    {
        return $this->relatedOne(Subject::class, 'subject_id');
    }

    public function lecturer(): DocumentQuery
    {
        return $this->relatedOne(User::class, 'lecturer_id');
    }

    public function teamLeader(): DocumentQuery
    {
        return $this->relatedOne(User::class, 'team_leader_id');
    }

    public function members(): DocumentIdRelation
    {
        return new DocumentIdRelation(User::class, $this, 'member_ids', fn (array $ids): array => app(UserRepository::class)->findMany($ids));
    }

    /** Tasks live in Firestore, so this is read as a property: $workgroup->tasks. */
    public function tasks(): Collection
    {
        return Task::forWorkgroup($this->id);
    }

    public function reports(): DocumentQuery
    {
        return $this->relatedMany(Report::class, fn (): array => app(ReportRepository::class)->forWorkgroup($this->id), ['workgroup_id' => $this->id]);
    }

    public function progressTrends(): DocumentQuery
    {
        return $this->relatedMany(ProgressTrend::class, fn (): array => app(ProgressTrendRepository::class)->forWorkgroup($this->id), ['workgroup_id' => $this->id]);
    }

    public function finalReport(): ?Report
    {
        return $this->final_report_id === null ? null : Report::find($this->final_report_id);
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
    public function everyone(): Collection
    {
        return $this->members->concat([$this->teamLeader])->filter()->unique('id')->values();
    }

    public function isFinalized(): bool
    {
        return $this->finalized_at !== null;
    }
}
