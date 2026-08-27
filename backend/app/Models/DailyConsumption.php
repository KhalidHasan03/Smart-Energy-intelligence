<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class DailyConsumption extends Model
{
    use HasFactory;

    protected $fillable = [
        'property_id',
        'date',
        'total_kwh',
        'total_cost',
        'source',
        'meta',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'total_kwh' => 'decimal:3',
            'total_cost' => 'decimal:2',
            'meta' => 'array',
        ];
    }

    /**
     * Inclusive date-range filter that works across MySQL and SQLite
     * (SQLite stores dates with a midnight time suffix).
     */
    public function scopeBetweenDates(Builder $query, mixed $from, mixed $to): Builder
    {
        return $query
            ->where('date', '>=', Carbon::parse($from)->startOfDay())
            ->where('date', '<=', Carbon::parse($to)->endOfDay());
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }
}
