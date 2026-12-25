<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Recommendation extends Model
{
    protected $fillable = [
        'property_id',
        'appliance_id',
        'rule_key',
        'title',
        'body',
        'category',
        'estimated_monthly_savings_kwh',
        'applied_savings_kwh',
        'applied_savings_money',
        'currency',
        'co2_kg_saved',
        'priority',
        'status',
        'generated_at',
        'applied_at',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'estimated_monthly_savings_kwh' => 'decimal:2',
            'applied_savings_kwh' => 'decimal:2',
            'applied_savings_money' => 'decimal:2',
            'co2_kg_saved' => 'decimal:2',
            'generated_at' => 'datetime',
            'applied_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function appliance(): ?BelongsTo
    {
        return $this->belongsTo(Appliance::class);
    }
}
