<?php

namespace App\Http\Filters;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Maps whitelisted query-string keys onto filterXxx() methods, plus safe sorting.
 *
 *   ?make=Ford,Toyota&price_max=40000&sort=-list_price
 */
abstract class QueryFilter
{
    /** @var list<string> Request keys this filter responds to. */
    protected array $filters = [];

    /** @var list<string> Columns the client may sort by. */
    protected array $sortable = [];

    protected string $defaultSort = '-id';

    public function __construct(protected Request $request) {}

    public function apply(Builder $query): Builder
    {
        foreach ($this->request->only($this->filters) as $key => $value) {
            if ($value === null || $value === '' || $value === []) {
                continue;
            }

            $this->{'filter'.Str::studly($key)}($query, $value);
        }

        return $this->sort($query);
    }

    protected function sort(Builder $query): Builder
    {
        $sort = (string) $this->request->input('sort', $this->defaultSort);

        if (! in_array(ltrim($sort, '-'), $this->sortable, true)) {
            $sort = $this->defaultSort;
        }

        return $query
            ->orderBy(ltrim($sort, '-'), str_starts_with($sort, '-') ? 'desc' : 'asc')
            ->orderBy($query->getModel()->getQualifiedKeyName());
    }

    /**
     * Accept either "a,b" or ["a", "b"].
     *
     * @return list<string>
     */
    protected function list(mixed $value): array
    {
        $items = is_array($value) ? $value : explode(',', (string) $value);

        return array_values(array_filter(array_map(fn ($item) => trim((string) $item), $items)));
    }

    /**
     * @template T of \BackedEnum
     *
     * @param  class-string<T>  $enum
     * @return list<T>
     */
    protected function enumList(mixed $value, string $enum): array
    {
        return array_values(array_filter(array_map(fn (string $item) => $enum::tryFrom($item), $this->list($value))));
    }
}
