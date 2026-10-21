<?php

namespace App\Support;

use App\Models\Document;
use Closure;

/**
 * A many-to-many relation stored as an id array on the owning document
 * (workgroup member_ids, class student_ids). It queries like any other
 * DocumentQuery and adds the attach/detach/sync calls the app uses.
 */
class DocumentIdRelation extends DocumentQuery
{
    /**
     * @param  class-string<Document>  $model
     * @param  Closure(list<int>): list<array>  $loader
     */
    public function __construct(string $model, private readonly Document $owner, private readonly string $field, Closure $loader)
    {
        parent::__construct($model, fn (): array => $loader($this->ids()));
    }

    /** @return list<int> */
    public function ids(): array
    {
        return array_values(array_map('intval', (array) ($this->owner->getAttribute($this->field) ?? [])));
    }

    /** @return array{attached: list<int>, detached: list<int>, updated: list<int>} */
    public function sync(mixed $ids): array
    {
        $target = $this->normalise($ids);
        $current = $this->ids();
        $this->store($target);

        return [
            'attached' => array_values(array_diff($target, $current)),
            'detached' => array_values(array_diff($current, $target)),
            'updated' => [],
        ];
    }

    public function syncWithoutDetaching(mixed $ids): array
    {
        $current = $this->ids();
        $this->store(array_merge($current, $this->normalise($ids)));

        return ['attached' => array_values(array_diff($this->normalise($ids), $current)), 'detached' => [], 'updated' => []];
    }

    /** Pivot data is accepted for Eloquent compatibility; the class already knows its subject. */
    public function attach(mixed $ids, array $pivot = []): void
    {
        $this->store(array_merge($this->ids(), $this->normalise($ids)));
    }

    public function detach(mixed $ids = null): int
    {
        $current = $this->ids();
        $remove = $ids === null ? $current : $this->normalise($ids);
        $this->store(array_values(array_diff($current, $remove)));

        return count(array_intersect($current, $remove));
    }

    /** @return list<int> */
    private function normalise(mixed $ids): array
    {
        $ids = $ids instanceof \Illuminate\Support\Collection ? $ids->all() : ($ids instanceof Document ? [$ids] : (array) $ids);

        // sync([id => pivot]) passes pivot data as the value
        if ($ids !== [] && ! array_is_list($ids) && is_array(reset($ids))) {
            $ids = array_keys($ids);
        }

        return array_values(array_unique(array_map(
            fn ($id): int => (int) ($id instanceof Document ? $id->getKey() : $id),
            $ids,
        )));
    }

    private function store(array $ids): void
    {
        $this->owner->update([$this->field => array_values(array_unique(array_map('intval', $ids)))]);
    }
}
