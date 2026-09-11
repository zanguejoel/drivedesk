<?php

namespace App\Http\Filters;

use App\Enums\VehicleCondition;
use App\Enums\VehicleStatus;
use App\Support\Like;
use Illuminate\Database\Eloquent\Builder;

final class VehicleFilter extends QueryFilter
{
    protected array $filters = [
        'search', 'status', 'condition', 'make', 'body_type', 'fuel_type',
        'year_min', 'year_max', 'price_min', 'price_max', 'mileage_max',
    ];

    protected array $sortable = ['list_price', 'year', 'mileage', 'stocked_at', 'make'];

    protected string $defaultSort = '-stocked_at';

    /**
     * Every word must match somewhere, so "ford hybrid" and "F-150 lariat" both work.
     */
    protected function filterSearch(Builder $query, mixed $term): void
    {
        $words = array_slice(preg_split('/\s+/', trim((string) $term)) ?: [], 0, 5);

        foreach ($words as $word) {
            $like = Like::contains($word);

            $query->where(fn (Builder $q) => $q
                ->where('make', 'like', $like)
                ->orWhere('model', 'like', $like)
                ->orWhere('trim', 'like', $like)
                ->orWhere('fuel_type', 'like', $like)
                ->orWhere('vin', 'like', $like)
                ->orWhere('stock_number', 'like', $like));
        }
    }

    protected function filterStatus(Builder $query, mixed $value): void
    {
        $query->whereIn('status', $this->enumList($value, VehicleStatus::class));
    }

    protected function filterCondition(Builder $query, mixed $value): void
    {
        $query->whereIn('condition', $this->enumList($value, VehicleCondition::class));
    }

    protected function filterMake(Builder $query, mixed $value): void
    {
        $query->whereIn('make', $this->list($value));
    }

    protected function filterBodyType(Builder $query, mixed $value): void
    {
        $query->whereIn('body_type', $this->list($value));
    }

    protected function filterFuelType(Builder $query, mixed $value): void
    {
        $query->whereIn('fuel_type', $this->list($value));
    }

    protected function filterYearMin(Builder $query, mixed $value): void
    {
        $query->where('year', '>=', (int) $value);
    }

    protected function filterYearMax(Builder $query, mixed $value): void
    {
        $query->where('year', '<=', (int) $value);
    }

    protected function filterPriceMin(Builder $query, mixed $value): void
    {
        $query->where('list_price', '>=', (float) $value);
    }

    protected function filterPriceMax(Builder $query, mixed $value): void
    {
        $query->where('list_price', '<=', (float) $value);
    }

    protected function filterMileageMax(Builder $query, mixed $value): void
    {
        $query->where('mileage', '<=', (int) $value);
    }
}
