<?php

namespace App\Models;

use App\Enums\VehicleCondition;
use App\Enums\VehicleStatus;
use Database\Factories\VehicleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'vin', 'stock_number', 'year', 'make', 'model', 'trim', 'body_type', 'fuel_type',
    'condition', 'exterior_color', 'mileage', 'cost', 'list_price', 'status', 'stocked_at',
])]
class Vehicle extends Model
{
    /** @use HasFactory<VehicleFactory> */
    use HasFactory, SoftDeletes;

    public const BODY_TYPES = ['sedan', 'suv', 'truck', 'coupe', 'hatchback', 'van'];

    public const FUEL_TYPES = ['gasoline', 'hybrid', 'electric', 'diesel'];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'mileage' => 'integer',
            'cost' => 'decimal:2',
            'list_price' => 'decimal:2',
            'status' => VehicleStatus::class,
            'condition' => VehicleCondition::class,
            'stocked_at' => 'date',
        ];
    }

    /** @return HasOne<Sale, $this> */
    public function sale(): HasOne
    {
        return $this->hasOne(Sale::class);
    }

    /** @return HasMany<Lead, $this> */
    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class);
    }

    #[Scope]
    protected function inStock(Builder $query): void
    {
        $query->where('status', '!=', VehicleStatus::Sold);
    }

    protected function title(): Attribute
    {
        return Attribute::get(fn () => trim("{$this->year} {$this->make} {$this->model} {$this->trim}"));
    }

    protected function daysInStock(): Attribute
    {
        return Attribute::get(fn () => (int) $this->stocked_at->diffInDays(now()->startOfDay()));
    }

    protected function projectedGross(): Attribute
    {
        return Attribute::get(fn () => round((float) $this->list_price - (float) $this->cost, 2));
    }
}
