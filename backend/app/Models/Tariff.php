<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Tariff extends Model
{
    use HasFactory;

    protected $fillable = [
        'property_id',
        'rate_per_kwh',
        'service_charge',
        'currency',
        'effective_from',
    ];

    protected function casts(): array
    {
        return [
            'rate_per_kwh' => 'decimal:4',
            'service_charge' => 'decimal:2',
            'effective_from' => 'date',
        ];
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }
}
