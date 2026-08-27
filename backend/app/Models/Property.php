<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Property extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'type',
        'address',
        'city',
        'country',
        'currency',
        'occupants',
        'area_sqft',
        'has_rooms',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'has_rooms' => 'boolean',
            'is_active' => 'boolean',
            'area_sqft' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class);
    }

    public function appliances(): HasMany
    {
        return $this->hasMany(Appliance::class);
    }

    public function tariffs(): HasMany
    {
        return $this->hasMany(Tariff::class);
    }

    public function dailyConsumptions(): HasMany
    {
        return $this->hasMany(DailyConsumption::class);
    }

    public function meterReadings(): HasMany
    {
        return $this->hasMany(MeterReading::class);
    }

    public function alerts(): HasMany
    {
        return $this->hasMany(Alert::class);
    }

    public function recommendations(): HasMany
    {
        return $this->hasMany(Recommendation::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Tariff effective for the given date (latest effective_from <= date).
     */
    public function tariffFor(string $date): ?Tariff
    {
        $tariff = $this->tariffs()
            ->whereDate('effective_from', '<=', $date)
            ->orderByDesc('effective_from')
            ->first();

        if ($tariff) {
            return $tariff;
        }

        return $this->tariffs()->orderBy('effective_from')->first();
    }

    /**
     * Platform default tariff used when a property has none configured.
     */
    public static function defaultRatePerKwh(): float
    {
        $value = \App\Support\Setting::get('default_tariff_rate');

        return $value !== null ? (float) $value : 0.15;
    }
}
