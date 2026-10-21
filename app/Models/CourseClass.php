<?php

namespace App\Models;

use App\Repositories\CourseClassRepository;
use App\Repositories\UserRepository;
use App\Repositories\WorkgroupRepository;
use App\Support\DocumentIdRelation;
use App\Support\DocumentQuery;
use Illuminate\Support\Collection;

/**
 * A class of a subject, e.g. "SWE 5" in WAD201. The admin manages classes;
 * workgroups belong to a class.
 */
class CourseClass extends Document
{
    protected array $relationMethods = ['subject', 'lecturer', 'workgroups', 'students'];

    protected array $singleRelations = ['subject', 'lecturer'];

    protected static function insertRecord(array $attributes): array
    {
        return app(CourseClassRepository::class)->create($attributes);
    }

    protected static function findRecord(string $id): ?array
    {
        return app(CourseClassRepository::class)->find($id);
    }

    protected static function updateRecord(string $id, array $attributes): ?array
    {
        return app(CourseClassRepository::class)->update($id, $attributes);
    }

    protected static function deleteRecord(string $id): void
    {
        app(CourseClassRepository::class)->delete($id);
    }

    protected static function allRecords(): array
    {
        return app(CourseClassRepository::class)->all();
    }

    public static function all(): Collection
    {
        return static::query()->get();
    }

    public function subject(): DocumentQuery
    {
        return $this->relatedOne(Subject::class, 'subject_id');
    }

    public function lecturer(): DocumentQuery
    {
        return $this->relatedOne(User::class, 'lecturer_id');
    }

    public function workgroups(): DocumentQuery
    {
        return $this->relatedMany(Workgroup::class, fn (): array => app(WorkgroupRepository::class)->forCourseClass($this->id));
    }

    /** The class roster: the students workgroups of this class are formed from. */
    public function students(): DocumentIdRelation
    {
        return new DocumentIdRelation(User::class, $this, 'student_ids', fn (array $ids): array => app(UserRepository::class)->findMany($ids));
    }

    /** @return array<int, int> */
    public function rosterIds(): array
    {
        return $this->students()->ids();
    }

    /** Classes a lecturer teaches, or that hold one of their workgroups. */
    public static function scopeVisibleTo(DocumentQuery $query, User $lecturer): DocumentQuery
    {
        return $query->where(function (DocumentQuery $query) use ($lecturer): void {
            $query->where('lecturer_id', $lecturer->id)
                ->orWhereHas('workgroups', fn (DocumentQuery $groups) => $groups->where('lecturer_id', $lecturer->id));
        });
    }
}
