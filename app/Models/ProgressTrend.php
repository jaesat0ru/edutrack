<?php

namespace App\Models;

use App\Repositories\ProgressTrendRepository;
use App\Support\DocumentQuery;

class ProgressTrend extends Document
{
    protected array $casts = [
        'recorded_at' => 'date',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    protected array $relationMethods = ['workgroup'];

    protected array $singleRelations = ['workgroup'];

    protected static function insertRecord(array $attributes): array
    {
        return app(ProgressTrendRepository::class)->create($attributes);
    }

    protected static function findRecord(string $id): ?array
    {
        return app(ProgressTrendRepository::class)->find($id);
    }

    protected static function updateRecord(string $id, array $attributes): ?array
    {
        return app(ProgressTrendRepository::class)->update($id, $attributes);
    }

    protected static function deleteRecord(string $id): void
    {
        app(ProgressTrendRepository::class)->delete($id);
    }

    protected static function allRecords(): array
    {
        return app(ProgressTrendRepository::class)->all();
    }

    public function workgroup(): DocumentQuery
    {
        return $this->relatedOne(Workgroup::class, 'workgroup_id');
    }
}
