<?php

namespace App\Models;

use App\Repositories\PlagiarismCheckRepository;
use App\Support\DocumentQuery;

class PlagiarismCheck extends Document
{
    protected array $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    protected array $relationMethods = ['report'];

    protected array $singleRelations = ['report'];

    protected static function insertRecord(array $attributes): array
    {
        return app(PlagiarismCheckRepository::class)->create($attributes);
    }

    protected static function findRecord(string $id): ?array
    {
        return app(PlagiarismCheckRepository::class)->find($id);
    }

    protected static function updateRecord(string $id, array $attributes): ?array
    {
        return app(PlagiarismCheckRepository::class)->update($id, $attributes);
    }

    protected static function deleteRecord(string $id): void
    {
        app(PlagiarismCheckRepository::class)->delete($id);
    }

    protected static function allRecords(): array
    {
        return app(PlagiarismCheckRepository::class)->all();
    }

    public function report(): DocumentQuery
    {
        return $this->relatedOne(Report::class, 'report_id');
    }
}
