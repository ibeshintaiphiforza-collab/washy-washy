<?php

namespace App\Models;

use App\Support\ServiceUnit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Service extends Model
{
    use HasFactory;

    protected $fillable = [
        'service_category_id', 'name', 'unit', 'price', 'express_price',
        'duration_hours', 'express_duration_hours', 'is_express_available',
        'min_qty', 'description', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'unit' => ServiceUnit::class,
            'price' => 'decimal:2',
            'express_price' => 'decimal:2',
            'duration_hours' => 'integer',
            'express_duration_hours' => 'integer',
            'is_express_available' => 'boolean',
            'min_qty' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function serviceCategory(): BelongsTo
    {
        return $this->belongsTo(ServiceCategory::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeExpressAvailable(Builder $query): Builder
    {
        return $query->where('is_express_available', true);
    }

    /** Harga yang berlaku untuk mode express/reguler. */
    public function priceFor(bool $express): float
    {
        if ($express && $this->is_express_available && $this->express_price !== null) {
            return (float) $this->express_price;
        }

        return (float) $this->price;
    }

    /** Durasi pengerjaan (jam) untuk mode express/reguler. */
    public function durationFor(bool $express): int
    {
        if ($express && $this->is_express_available) {
            return (int) ($this->express_duration_hours ?? $this->duration_hours);
        }

        return (int) $this->duration_hours;
    }
}
