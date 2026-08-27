<?php

namespace App\Domain\Billing;

use Illuminate\Support\Carbon;

final readonly class TariffSnapshot
{
    public function __construct(
        public float $ratePerKwh,
        public float $serviceCharge,
        public string $currency,
        public Carbon $effectiveFrom,
        public bool $isDefault,
    ) {
    }
}
