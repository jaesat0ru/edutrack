<?php

namespace App\Support;

use App\Models\Document;
use Closure;
use Illuminate\Support\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator as LengthAwarePaginatorContract;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

/**
 * Eloquent-style query chains over Firestore records. Records are loaded
 * through the repository and filtered, sorted and counted in PHP.
 *
 * @mixin Collection
 */
class DocumentQuery
{
    /** @var list<array{0: string, 1: Closure}> */
    private array $conditions = [];

    /** @var list<array{0: string, 1: string}> */
    private array $orders = [];

    /** @var list<string> */
    private array $counts = [];

    private ?int $limit = null;

    /** Attributes a created child gets, such as the owner's foreign key (like Eloquent's hasMany). */
    private array $defaults = [];

    /**
     * @param  class-string<Document>  $model
     * @param  Closure(): list<array>  $source
     */
    public function __construct(protected readonly string $model, protected readonly Closure $source) {}

    public function where(mixed $column, mixed $operator = null, mixed $value = null, string $boolean = 'and'): static
    {
        if ($column instanceof Closure) {
            $nested = new static($this->model, fn (): array => []);
            $column($nested);
            $this->conditions[] = [$boolean, fn (Document $m): bool => $nested->matches($m)];

            return $this;
        }

        if (is_array($column)) {
            foreach ($column as $key => $item) {
                $this->where($key, '=', $item, $boolean);
            }

            return $this;
        }

        if ($value === null && func_num_args() === 2) {
            [$value, $operator] = [$operator, '='];
        }

        $column = $this->column($column);
        $this->conditions[] = [$boolean, fn (Document $m): bool => $this->compare($this->attribute($m, $column), (string) $operator, $value)];

        return $this;
    }

    public function withDefaults(array $defaults): static
    {
        $this->defaults = $defaults;

        return $this;
    }

    public function whereDate(string $column, mixed $value): static
    {
        $column = $this->column($column);
        $day = Carbon::parse($value)->toDateString();
        $this->conditions[] = ['and', function (Document $m) use ($column, $day): bool {
            $actual = $this->attribute($m, $column);

            return $actual !== null && Carbon::parse($actual)->toDateString() === $day;
        }];

        return $this;
    }

    /** Supports the LOWER(column) = ? and LOWER(column) LIKE ? shapes the app uses. */
    public function whereRaw(string $sql, array $bindings = []): static
    {
        if (! preg_match('/^LOWER\((\w+)\)\s*(=|LIKE)\s*\?$/i', trim($sql), $m)) {
            throw new \InvalidArgumentException('Unsupported whereRaw expression: '.$sql);
        }

        $column = $this->column($m[1]);
        $operator = strtoupper($m[2]);
        $pattern = mb_strtolower((string) $bindings[0]);
        $this->conditions[] = ['and', function (Document $model) use ($column, $operator, $pattern): bool {
            $actual = mb_strtolower((string) $model->getAttribute($column));
            if ($operator === '=') {
                return $actual === $pattern;
            }

            $regex = '/^'.str_replace('%', '.*', preg_quote($pattern, '/')).'$/su';

            return (bool) preg_match($regex, $actual);
        }];

        return $this;
    }

    public function create(array $attributes): Document
    {
        return ($this->model)::create($attributes + $this->defaults);
    }

    public function orWhere(mixed $column, mixed $operator = null, mixed $value = null): static
    {
        return func_num_args() === 2
            ? $this->where($column, '=', $operator, 'or')
            : $this->where($column, $operator, $value, 'or');
    }

    public function whereIn(string $column, iterable $values, string $boolean = 'and', bool $not = false): static
    {
        $column = $this->column($column);
        $values = collect($values)->all();
        $this->conditions[] = [$boolean, function (Document $m) use ($column, $values, $not): bool {
            $found = false;
            foreach ($values as $value) {
                if ($this->compare($this->attribute($m, $column), '=', $value)) {
                    $found = true;
                    break;
                }
            }

            return $found !== $not;
        }];

        return $this;
    }

    public function whereNotIn(string $column, iterable $values): static
    {
        return $this->whereIn($column, $values, 'and', true);
    }

    public function whereNull(string $column, string $boolean = 'and', bool $not = false): static
    {
        $column = $this->column($column);
        $this->conditions[] = [$boolean, fn (Document $m): bool => ($this->attribute($m, $column) === null) !== $not];

        return $this;
    }

    public function whereNotNull(string $column): static
    {
        return $this->whereNull($column, 'and', true);
    }

    public function whereKey(mixed $ids): static
    {
        return $this->whereIn('id', is_iterable($ids) ? $ids : [$ids]);
    }

    public function whereKeyNot(mixed $ids): static
    {
        return $this->whereIn('id', is_iterable($ids) ? $ids : [$ids], 'and', true);
    }

    public function whereHas(string $relation, ?Closure $callback = null, string $boolean = 'and', bool $not = false): static
    {
        // 'a.b' means: has an `a` that has a `b` (the callback applies to the last relation).
        if (str_contains($relation, '.')) {
            [$first, $rest] = explode('.', $relation, 2);

            return $this->whereHas($first, fn (self $query) => $query->whereHas($rest, $callback), $boolean, $not);
        }

        $this->conditions[] = [$boolean, function (Document $m) use ($relation, $callback, $not): bool {
            $query = $m->{$relation}();
            if ($callback !== null) {
                $callback($query);
            }

            return $query->exists() !== $not;
        }];

        return $this;
    }

    public function orWhereHas(string $relation, ?Closure $callback = null): static
    {
        return $this->whereHas($relation, $callback, 'or');
    }

    public function has(string $relation): static
    {
        return $this->whereHas($relation);
    }

    public function doesntHave(string $relation): static
    {
        return $this->whereHas($relation, null, 'and', true);
    }

    public function orderBy(string $column, string $direction = 'asc'): static
    {
        $this->orders[] = [$this->column($column), strtolower($direction)];

        return $this;
    }

    public function orderByDesc(string $column): static
    {
        return $this->orderBy($column, 'desc');
    }

    public function latest(string $column = 'created_at'): static
    {
        return $this->orderBy($column, 'desc');
    }

    public function oldest(string $column = 'created_at'): static
    {
        return $this->orderBy($column);
    }

    public function limit(int $limit): static
    {
        $this->limit = $limit;

        return $this;
    }

    public function take(int $limit): static
    {
        return $this->limit($limit);
    }

    public function when(mixed $value, callable $callback, ?callable $default = null): static
    {
        $value = $value instanceof Closure ? $value($this) : $value;
        $apply = $value ? $callback : $default;

        return $apply === null ? $this : ($apply($this, $value) ?? $this);
    }

    public function with(mixed ...$relations): static
    {
        return $this;
    }

    public function select(mixed ...$columns): static
    {
        return $this;
    }

    public function lockForUpdate(): static
    {
        return $this;
    }

    public function withCount(string|array $relations): static
    {
        foreach ((array) $relations as $relation) {
            $this->counts[] = $relation;
        }

        return $this;
    }

    public function get(mixed $columns = ['*']): EloquentCollection
    {
        $models = collect(($this->source)())
            ->map(fn (array $record): Document => ($this->model)::hydrate($record))
            ->filter(fn (Document $m): bool => $this->matches($m))
            ->values();

        foreach (array_reverse($this->orders) as [$column, $direction]) {
            $models = $models->sort(function (Document $a, Document $b) use ($column, $direction): int {
                $result = $this->order($a->getAttribute($column), $b->getAttribute($column));

                return $direction === 'desc' ? -$result : $result;
            })->values();
        }

        if ($this->limit !== null) {
            $models = $models->take($this->limit)->values();
        }

        foreach ($this->counts as $relation) {
            $models->each(fn (Document $m) => $m->setVirtualAttribute($relation.'_count', $m->{$relation}()->count()));
        }

        return new EloquentCollection($models->all());
    }

    public function first(mixed $columns = ['*']): ?Document
    {
        return (clone $this)->limit(1)->get()->first();
    }

    public function firstOrCreate(array $attributes, array $values = []): Document
    {
        return ((clone $this)->where($attributes)->first())
            ?? $this->create(array_merge($attributes, $values));
    }

    public function updateOrCreate(array $attributes, array $values = []): Document
    {
        $existing = (clone $this)->where($attributes)->first();
        if ($existing === null) {
            return $this->create(array_merge($attributes, $values));
        }
        $existing->update($values);

        return $existing;
    }

    public function update(array $values): int
    {
        $models = $this->get();
        $models->each(fn (Document $model) => $model->update($values));

        return $models->count();
    }

    public function delete(): int
    {
        $models = $this->get();
        $models->each(fn (Document $model) => $model->delete());

        return $models->count();
    }

    public function firstOrFail(mixed $columns = ['*']): Document
    {
        return $this->first() ?? throw (new ModelNotFoundException)->setModel($this->model);
    }

    public function find(mixed $id): ?Document
    {
        return (clone $this)->whereKey($id)->first();
    }

    public function findOrFail(mixed $id): Document
    {
        return $this->find($id) ?? throw (new ModelNotFoundException)->setModel($this->model, [$id]);
    }

    public function pluck(string $column, ?string $key = null): Collection
    {
        return $this->get()->pluck($this->column($column), $key === null ? null : $this->column($key));
    }

    public function value(string $column): mixed
    {
        return $this->first()?->getAttribute($this->column($column));
    }

    public function count(): int
    {
        return $this->get()->count();
    }

    public function exists(): bool
    {
        return $this->count() > 0;
    }

    public function doesntExist(): bool
    {
        return ! $this->exists();
    }

    public function paginate(int $perPage = 15): LengthAwarePaginatorContract
    {
        $page = Paginator::resolveCurrentPage();
        $all = $this->get();

        return new LengthAwarePaginator(
            $all->forPage($page, $perPage)->values(),
            $all->count(),
            $perPage,
            $page,
            ['path' => Paginator::resolveCurrentPath()],
        );
    }

    public function matches(Document $model): bool
    {
        $result = null;
        foreach ($this->conditions as [$boolean, $test]) {
            $passes = $test($model);
            $result = $result === null ? $passes : ($boolean === 'or' ? $result || $passes : $result && $passes);
        }

        return $result ?? true;
    }

    /** Model scopes (scopeVisibleTo) chain like Eloquent scopes; anything else runs on the result collection. */
    public function __call(string $method, array $arguments): mixed
    {
        $scope = 'scope'.ucfirst($method);
        if (method_exists($this->model, $scope)) {
            ($this->model)::{$scope}($this, ...$arguments);

            return $this;
        }

        return $this->get()->{$method}(...$arguments);
    }

    /** Reads a column, following Eloquent's column->key JSON path syntax. */
    private function attribute(Document $model, string $column): mixed
    {
        [$name, $path] = array_pad(explode('->', $column, 2), 2, null);
        $value = $model->getAttribute($name);

        return $path === null ? $value : data_get($value, str_replace('->', '.', $path));
    }

    private function column(string $column): string
    {
        return str_contains($column, '.') ? substr($column, strrpos($column, '.') + 1) : $column;
    }

    private function compare(mixed $actual, string $operator, mixed $expected): bool
    {
        if (is_bool($actual)) {
            $actual = (int) $actual;
        }
        if (is_bool($expected)) {
            $expected = (int) $expected;
        }

        return match (strtolower($operator)) {
            '=', '==' => $this->equal($actual, $expected),
            '!=', '<>' => ! $this->equal($actual, $expected),
            '<' => $actual !== null && $this->order($actual, $expected) < 0,
            '<=' => $actual !== null && $this->order($actual, $expected) <= 0,
            '>' => $actual !== null && $this->order($actual, $expected) > 0,
            '>=' => $actual !== null && $this->order($actual, $expected) >= 0,
            'like' => is_string($actual) && (bool) preg_match('/^'.str_replace('%', '.*', preg_quote((string) $expected, '/')).'$/i', $actual),
            default => throw new \InvalidArgumentException("Unsupported operator [{$operator}]."),
        };
    }

    private function equal(mixed $a, mixed $b): bool
    {
        if ($a === null || $b === null) {
            return $a === $b;
        }
        if (is_numeric($a) && is_numeric($b)) {
            return (float) $a === (float) $b;
        }

        return is_string($a) && is_string($b) ? strcasecmp($a, $b) === 0 : $a == $b;
    }

    private function order(mixed $a, mixed $b): int
    {
        if (is_string($a) && is_string($b) && ! (is_numeric($a) && is_numeric($b))) {
            return strcasecmp($a, $b);
        }

        return $a <=> $b;
    }
}
