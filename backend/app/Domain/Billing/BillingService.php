<?php

namespace App\Domain\Billing;

use App\Models\Property;
use Illuminate\Support\Facades\Date;

class BillingService
{
    /**
     * Resolve the tariff applicable to a property on a given date.
     * Falls back to the latest configured tariff, then platform default.
     */
    public function resolveTariff(Property $property, ?string $date = null): TariffSnapshot
    {
        $date ??= Date::today()->toDateString();

        $tariff = $property->tariffFor($date);

        if ($tariff !== null) {
            return new TariffSnapshot(
                ratePerKwh: (float) $tariff->rate_per_kwh,
                serviceCharge: (float) $tariff->service_charge,
                currency: $tariff->currency,
                effectiveFrom: $tariff->effective_from,
                isDefault: false,
            );
        }

        return new TariffSnapshot(
            ratePerKwh: Property::defaultRatePerKwh(),
            serviceCharge: 0.0,
            currency: $property->currency,
            effectiveFrom: Date::today(),
            isDefault: true,
        );
    }

    public function costForKwh(float $kwh, float $ratePerKwh): float
    {
        return round($kwh * $ratePerKwh, 2);
    }

    /**
     * Full bill for an arbitrary period: kWh total, energy cost, service charge, grand total.
     *
     * @return array{kwh: float, energy_cost: float, service_charge: float, total: float, currency: string, is_projected: bool}
     */
    public function buildBill(Property $property, string $periodStart, string $periodEnd): array
    {
        $rows = $property->dailyConsumptions()
            ->betweenDates($periodStart, $periodEnd)
            ->get(['total_kwh', 'total_cost']);

        $kwh = (float) $rows->sum('total_kwh');
        $energyCost = round((float) $rows->sum('total_cost'), 2);

        $snapshot = $this->resolveTariff($property);

        return [
            'kwh' => round($kwh, 3),
            'energy_cost' => $energyCost,
            'service_charge' => $snapshot->serviceCharge,
            'total' => round($energyCost + $snapshot->serviceCharge, 2),
            'currency' => $snapshot->currency,
            'is_projected' => false,
        ];
    }

    /**
     * Projected end-of-month bill: actual to date + remaining days at current daily average.
     */
    public function projectCurrentMonthBill(Property $property): array
    {
        $bill = $this->buildBill($property, now()->startOfMonth()->toDateString(), now()->toDateString());

        $daysInMonth = now()->daysInMonth;
        $daysElapsed = max(1, now()->day);
        $remainingDays = $daysInMonth - $daysElapsed;

        $dailyAvgKwh = $bill['kwh'] / $daysElapsed;
        $projectedKwh = $bill['kwh'] + ($dailyAvgKwh * $remainingDays);
        $projectedEnergyCost = $this->costForKwh($projectedKwh, $this->resolveTariff($property)->ratePerKwh);

        return [
            ...$bill,
            'kwh' => round($projectedKwh, 3),
            'energy_cost' => $projectedEnergyCost,
            'service_charge' => $bill['service_charge'],
            'total' => round($projectedEnergyCost + $bill['service_charge'], 2),
            'is_projected' => true,
            'actual_kwh_to_date' => $bill['kwh'],
            'actual_cost_to_date' => $bill['energy_cost'],
        ];
    }
}
