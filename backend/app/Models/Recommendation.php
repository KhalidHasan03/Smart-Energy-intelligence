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
        'priority',
        'status',
        'generated_at',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'estimated_monthly_savings_kwh' => 'decimal:2',
            'generated_at' => 'datetime',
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
