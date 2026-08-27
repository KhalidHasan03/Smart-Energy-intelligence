<?php

namespace App\Domain\Alerts;

use App\Models\Property;

interface AlertRule
{
    public function evaluate(Property $property): ?AlertDraft;
}
