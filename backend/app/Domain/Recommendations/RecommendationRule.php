<?php

namespace App\Domain\Recommendations;

use App\Models\Property;

interface RecommendationRule
{
    /**
     * Evaluate a property; return zero or more recommendation drafts.
     *
     * @return list<RecommendationDraft>
     */
    public function evaluate(Property $property): array;
}
