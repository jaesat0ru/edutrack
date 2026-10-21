<?php

namespace App\Models;

use App\Repositories\CourseClassRepository;
use App\Repositories\SubjectRepository;
use App\Repositories\WorkgroupRepository;
use App\Support\DocumentQuery;
use Illuminate\Support\Collection;

class Subject extends Document
{
    protected array $casts = [
        'created_at' => 'datetime',
        'credits' => 'int',
    ];

    protected array $relationMethods = ['lecturer', 'workgroups', 'courseClasses'];

    protected array $singleRelations = ['lecturer'];

    protected static function insertRecord(array $attributes): array
    {
        return app(SubjectRepository::class)->create($attributes);
    }

    protected static function findRecord(string $id): ?array
    {
        return app(SubjectRepository::class)->find($id);
    }

    protected static function updateRecord(string $id, array $attributes): ?array
    {
        return app(SubjectRepository::class)->update($id, $attributes);
    }

    protected static function deleteRecord(string $id): void
    {
        app(SubjectRepository::class)->delete($id);
    }

    protected static function allRecords(): array
    {
        return app(SubjectRepository::class)->all();
    }

    public static function all(): Collection
    {
        return static::query()->get();
    }

    public function lecturer(): DocumentQuery
    {
        return $this->relatedOne(User::class, 'lecturer_id');
    }

    public function workgroups(): DocumentQuery
    {
        return $this->relatedMany(Workgroup::class, fn (): array => app(WorkgroupRepository::class)->forSubject($this->id));
    }

    public function courseClasses(): DocumentQuery
    {
        return $this->relatedMany(CourseClass::class, fn (): array => app(CourseClassRepository::class)->forSubject($this->id));
    }
}
