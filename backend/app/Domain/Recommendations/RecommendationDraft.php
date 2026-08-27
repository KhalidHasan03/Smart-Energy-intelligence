<?php

namespace App\Domain\Recommendations;

final readonly class RecommendationDraft
{
    public function __construct(
        public string $ruleKey,
        public string $title,
        public string $body,
        public ?int $applianceId = null,
        public ?string $category = null,
        public float $estimatedMonthlySavingsKwh = 0.0,
        public string $priority = 'medium',
    ) {
    }
}
