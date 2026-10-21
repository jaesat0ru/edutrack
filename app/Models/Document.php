<?php

namespace App\Models;

use DateTimeInterface;
use Illuminate\Contracts\Support\Arrayable;
use JsonSerializable;
use Illuminate\Contracts\Routing\UrlRoutable;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Carbon;
use App\Support\DocumentQuery;

/**
 * A record stored in Firestore. It is not an Eloquent model, but it keeps the
 * parts of the Eloquent API the app uses: attribute and relation properties,
 * update(), save(), delete(), wasChanged() and route model binding.
 */
abstract class Document implements Arrayable, JsonSerializable, UrlRoutable
{
    /** @var array<string, mixed> */
    protected array $attributes = [];

    /** @var array<string, mixed> */
    private array $dirty = [];

    /** @var array<string, mixed> */
    private array $changes = [];

    /** @var array<string, mixed> */
    private array $relationCache = [];

    public bool $exists = false;

    /** @var array<string, string> attribute => int|float|bool|datetime */
    protected array $casts = ['created_at' => 'datetime'];

    /** @var list<string> Methods that resolve a related record; read them as properties. */
    protected array $relationMethods = [];

    /** @var list<string> Relation methods that resolve to a single record instead of a list. */
    protected array $singleRelations = [];

    abstract protected static function insertRecord(array $attributes): array;

    abstract protected static function findRecord(string $id): ?array;

    abstract protected static function updateRecord(string $id, array $attributes): ?array;

    abstract protected static function deleteRecord(string $id): void;

    /** @return list<array> */
    protected static function allRecords(): array
    {
        throw new \LogicException(static::class.' cannot be listed.');
    }

    public static function query(): DocumentQuery
    {
        return new DocumentQuery(static::class, fn (): array => static::allRecords());
    }

    public static function __callStatic(string $method, array $arguments): mixed
    {
        return static::query()->{$method}(...$arguments);
    }

    protected function relatedMany(string $model, callable $records, array $defaults = []): DocumentQuery
    {
        return (new DocumentQuery($model, fn (): array => $records()))->withDefaults($defaults);
    }

    protected function relatedOne(string $model, string $foreignKey): DocumentQuery
    {
        return new DocumentQuery($model, function () use ($model, $foreignKey): array {
            $id = $this->getAttribute($foreignKey);
            $record = $id === null ? null : $model::findRecord((string) $id);

            return $record === null ? [] : [$record];
        });
    }

    protected static function defaults(): array
    {
        return [];
    }

    public function __construct(array $attributes = [])
    {
        foreach ($attributes as $key => $value) {
            $this->attributes[$key] = static::toStorage($value);
        }
    }

    public static function hydrate(array $record): static
    {
        $document = new static($record);
        $document->exists = true;

        return $document;
    }

    public static function create(array $attributes): static
    {
        return static::hydrate(static::insertRecord(static::toStorageArray($attributes + static::defaults())));
    }

    public static function find(int|string|null $id): ?static
    {
        if ($id === null || $id === '') {
            return null;
        }

        $record = static::findRecord((string) $id);

        return $record === null ? null : static::hydrate($record);
    }

    public static function findOrFail(int|string|null $id): static
    {
        return static::find($id) ?? throw (new ModelNotFoundException)->setModel(static::class, [$id]);
    }

    public function __get(string $key): mixed
    {
        return $this->getAttribute($key);
    }

    public function __set(string $key, mixed $value): void
    {
        $this->setAttribute($key, $value);
    }

    public function __isset(string $key): bool
    {
        return $this->getAttribute($key) !== null;
    }

    public function getAttribute(string $key): mixed
    {
        if (! array_key_exists($key, $this->attributes)) {
            if (in_array($key, $this->relationMethods, true)) {
                return $this->relationCache[$key] ??= $this->resolveRelation($key);
            }

            return null;
        }

        return $this->cast($key, $this->attributes[$key]);
    }

    public function setAttribute(string $key, mixed $value): static
    {
        $value = static::toStorage($value);
        $current = $this->attributes[$key] ?? null;

        if (array_key_exists($key, $this->attributes) && $this->sameValue($current, $value)) {
            return $this;
        }

        $this->attributes[$key] = $value;
        $this->dirty[$key] = $value;
        $this->relationCache = [];

        return $this;
    }

    public function forceFill(array $attributes): static
    {
        return $this->fill($attributes);
    }

    public function fill(array $attributes): static
    {
        foreach ($attributes as $key => $value) {
            $this->setAttribute($key, $value);
        }

        return $this;
    }

    public function update(array $attributes): bool
    {
        return $this->fill($attributes)->save();
    }

    public function updateQuietly(array $attributes): bool
    {
        return $this->update($attributes);
    }

    public function save(): bool
    {
        if (! $this->exists) {
            $this->attributes = static::insertRecord(static::toStorageArray(static::defaults() + $this->attributes));
            $this->exists = true;
            $this->dirty = [];

            return true;
        }

        $this->changes = $this->dirty;

        if ($this->dirty !== []) {
            $record = static::updateRecord((string) $this->attributes['id'], $this->dirty);
            $this->attributes = $record ?? $this->attributes;
        }

        $this->dirty = [];

        return true;
    }

    public function delete(): bool
    {
        static::deleteRecord((string) $this->attributes['id']);
        $this->exists = false;

        return true;
    }

    public function wasChanged(string|array|null $attributes = null): bool
    {
        if ($attributes === null) {
            return $this->changes !== [];
        }

        foreach ((array) $attributes as $attribute) {
            if (array_key_exists($attribute, $this->changes)) {
                return true;
            }
        }

        return false;
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    /** Reloads this record from Firestore in place. */
    public function refresh(): static
    {
        $record = static::findRecord((string) $this->getKey());
        $this->attributes = $record ?? $this->attributes;
        $this->dirty = [];
        $this->relationCache = [];

        return $this;
    }

    public function fresh(): ?static
    {
        return static::find($this->attributes['id'] ?? null);
    }

    private function resolveRelation(string $key): mixed
    {
        $result = $this->{$key}();

        if ($result instanceof DocumentQuery) {
            return in_array($key, $this->singleRelations, true) ? $result->first() : $result->get();
        }

        return $result instanceof \Illuminate\Database\Eloquent\Relations\Relation ? $result->get() : $result;
    }

    /** Sets a computed value (like a relation count) without marking it as changed. */
    public function setVirtualAttribute(string $key, mixed $value): void
    {
        $this->attributes[$key] = $value;
    }

    public function is(?self $other): bool
    {
        return $other !== null && static::class === $other::class && (string) $this->getKey() === (string) $other->getKey();
    }

    public function isNot(?self $other): bool
    {
        return ! $this->is($other);
    }

    public function setRelation(string $name, mixed $value): static
    {
        $this->relationCache[$name] = $value;

        return $this;
    }

    /** Relations resolve on first use, so there is nothing to eager load. */
    public function load(mixed ...$relations): static
    {
        return $this;
    }

    public function loadMissing(mixed ...$relations): static
    {
        return $this;
    }

    public function getKeyName(): string
    {
        return 'id';
    }

    public function only(array|string $attributes): array
    {
        return array_intersect_key($this->toArray(), array_flip((array) $attributes));
    }

    public function getKey(): int|string|null
    {
        return $this->attributes['id'] ?? null;
    }

    public function toArray(): array
    {
        $array = $this->attributes;

        foreach ($this->casts as $key => $cast) {
            if (str_starts_with($cast, 'decimal:') && isset($array[$key])) {
                $array[$key] = $this->cast($key, $array[$key]);
            }
        }

        return $array;
    }

    public function getRouteKey(): mixed
    {
        return $this->getKey();
    }

    public function getRouteKeyName(): string
    {
        return 'id';
    }

    public function resolveRouteBinding($value, $field = null): ?static
    {
        return static::find((string) $value);
    }

    public function resolveChildRouteBinding($childType, $value, $field): ?static
    {
        return null;
    }

    protected static function toStorage(mixed $value): mixed
    {
        return $value instanceof DateTimeInterface ? Carbon::instance($value)->toAtomString() : $value;
    }

    protected static function toStorageArray(array $attributes): array
    {
        return array_map(static::toStorage(...), $attributes);
    }

    private function cast(string $key, mixed $value): mixed
    {
        if ($value === null) {
            return null;
        }

        $cast = $this->casts[$key] ?? null;

        if (is_string($cast) && str_starts_with($cast, 'decimal:')) {
            return number_format((float) $value, (int) substr($cast, 8), '.', '');
        }

        return match ($cast) {
            'int' => (int) $value,
            'float' => (float) $value,
            'bool' => (bool) $value,
            'datetime' => Carbon::parse($value)->setTimezone(config('app.timezone')),
            'date' => Carbon::parse($value)->startOfDay(),
            default => $value,
        };
    }

    private function sameValue(mixed $a, mixed $b): bool
    {
        if (is_numeric($a) && is_numeric($b)) {
            return (float) $a === (float) $b;
        }

        return $a === $b;
    }
}
