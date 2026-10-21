<?php

namespace App\Models;

use App\Repositories\AcademicRecordRepository;
use App\Support\DocumentQuery;

class AcademicRecord extends Document
{
    protected array $casts = [
        'cgpa' => 'decimal:2',
        'semester' => 'integer',
        'recorded_at' => 'date',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    protected array $relationMethods = ['user'];

    protected array $singleRelations = ['user'];

    protected static function insertRecord(array $attributes): array
    {
        return app(AcademicRecordRepository::class)->create($attributes);
    }

    protected static function findRecord(string $id): ?array
    {
        return app(AcademicRecordRepository::class)->find($id);
    }

    protected static function updateRecord(string $id, array $attributes): ?array
    {
        return app(AcademicRecordRepository::class)->update($id, $attributes);
    }

    protected static function deleteRecord(string $id): void
    {
        app(AcademicRecordRepository::class)->delete($id);
    }

    protected static function allRecords(): array
    {
        return app(AcademicRecordRepository::class)->all();
    }

    public function user(): DocumentQuery
    {
        return $this->relatedOne(User::class, 'user_id');
    }
}
