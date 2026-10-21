<?php

namespace App\Models;

use App\Repositories\HistoryEventRepository;
use App\Support\DocumentQuery;

class HistoryEvent extends Document
{
    protected array $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    protected array $relationMethods = ['user', 'workgroup'];

    protected array $singleRelations = ['user', 'workgroup'];

    protected static function insertRecord(array $attributes): array
    {
        return app(HistoryEventRepository::class)->create($attributes);
    }

    protected static function findRecord(string $id): ?array
    {
        return app(HistoryEventRepository::class)->find($id);
    }

    protected static function updateRecord(string $id, array $attributes): ?array
    {
        return app(HistoryEventRepository::class)->update($id, $attributes);
    }

    protected static function deleteRecord(string $id): void
    {
        app(HistoryEventRepository::class)->delete($id);
    }

    protected static function allRecords(): array
    {
        return app(HistoryEventRepository::class)->all();
    }

    public function user(): DocumentQuery
    {
        return $this->relatedOne(User::class, 'user_id');
    }

    public function workgroup(): DocumentQuery
    {
        return $this->relatedOne(Workgroup::class, 'workgroup_id');
    }
}
