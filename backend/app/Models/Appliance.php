<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Appliance extends Model
{
    use HasFactory;

    protected $fillable = [
        'property_id',
        'room_id',
        'appliance_category_id',
        'name',
        'brand',
        'model',
        'wattage',
        'quantity',
        'avg_hours_per_day',
        'purchase_year',
        'star_rating',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'wattage' => 'decimal:2',
            'avg_hours_per_day' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ApplianceCategory::class, 'appliance_category_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Daily energy usage of this appliance in kWh.
     */
    public function dailyKwh(): float
    {
        return ((float) $this->wattage * $this->quantity * (float) $this->avg_hours_per_day) / 1000;
    }
}
