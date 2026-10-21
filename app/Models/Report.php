<?php

namespace App\Models;

use App\Repositories\PlagiarismCheckRepository;
use App\Repositories\ReportRepository;
use App\Support\DocumentQuery;

class Report extends Document
{
    protected array $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    protected array $relationMethods = ['workgroup', 'generator', 'plagiarismCheck'];

    protected array $singleRelations = ['workgroup', 'generator', 'plagiarismCheck'];

    protected static function insertRecord(array $attributes): array
    {
        return app(ReportRepository::class)->create($attributes);
    }

    protected static function findRecord(string $id): ?array
    {
        return app(ReportRepository::class)->find($id);
    }

    protected static function updateRecord(string $id, array $attributes): ?array
    {
        return app(ReportRepository::class)->update($id, $attributes);
    }

    protected static function deleteRecord(string $id): void
    {
        app(ReportRepository::class)->delete($id);
    }

    protected static function allRecords(): array
    {
        return app(ReportRepository::class)->all();
    }

    public function workgroup(): DocumentQuery
    {
        return $this->relatedOne(Workgroup::class, 'workgroup_id');
    }

    public function generator(): DocumentQuery
    {
        return $this->relatedOne(User::class, 'generated_by');
    }

    public function plagiarismCheck(): DocumentQuery
    {
        return $this->relatedMany(PlagiarismCheck::class, fn (): array => app(PlagiarismCheckRepository::class)->forReport($this->id));
    }
}
