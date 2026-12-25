<?php

namespace App\Domain\Billing;

use App\Domain\Consumption\ConsumptionCalculator;
use App\Models\Property;
use Illuminate\Support\Carbon;

class RoomCostSplitService
{
    public function __construct(
        private readonly BillingService $billing,
        private readonly ConsumptionCalculator $calculator,
    ) {
    }

    /**
     * @param array<string,mixed> $options
     * @return array<string,mixed>
     */
    public function split(Property $property, array $options = [], ?Carbon $asOf = null): array
    {
        $asOf ??= now();
        $period = ($options['period'] ?? 'current_month') === 'projected' ? 'projected' : 'current_month';
        $mode = ($options['mode'] ?? 'by_usage') === 'equal_people' ? 'equal_people' : 'by_usage';
        $peopleCount = max(1, (int) ($options['people_count'] ?? ($property->occupants ?: 1)));
        $roomPeople = is_array($options['room_people'] ?? null) ? $options['room_people'] : [];

        $tariff = $this->billing->resolveTariff($property, $asOf->toDateString());

        if ($period === 'projected') {
            $bill = $this->billing->projectCurrentMonthBill($property);
            $label = 'Projected month-end';
        } else {
            $bill = $this->billing->buildBill($property, $asOf->copy()->startOfMonth()->toDateString(), $asOf->copy()->toDateString());
            $label = 'Current month to date';
        }

        $totalKwh = round((float) ($bill['kwh'] ?? 0), 3);
        $energyCost = round((float) ($bill['energy_cost'] ?? 0), 2);
        $serviceCharge = round((float) ($bill['service_charge'] ?? 0), 2);
        $totalCost = round((float) ($bill['total'] ?? ($energyCost + $serviceCharge)), 2);

        $appliances = $property->appliances()->active()->with('room:id,name')->get();

        $groups = [];
        foreach ($appliances as $appliance) {
            $key = $appliance->room_id ? (string) $appliance->room_id : 'unassigned';
            if (! isset($groups[$key])) {
                $groups[$key] = [
                    'room_id' => $appliance->room_id ? (int) $appliance->room_id : null,
                    'room_name' => $appliance->room?->name ?? 'Unassigned',
                    'daily_kwh' => 0.0,
                    'appliance_count' => 0,
                ];
            }
            $groups[$key]['daily_kwh'] += $appliance->dailyKwh();
            $groups[$key]['appliance_count']++;
        }

        if (empty($groups)) {
            $groups['unassigned'] = [
                'room_id' => null,
                'room_name' => 'Unassigned',
                'daily_kwh' => 0.0,
                'appliance_count' => 0,
            ];
        }

        $dailyTotal = array_sum(array_column($groups, 'daily_kwh'));
        $values = array_values($groups);
        $lastIndex = count($values) - 1;
        $allocatedCost = 0.0;
        $allocatedKwh = 0.0;
        $rows = [];

        foreach ($values as $index => $group) {
            $weight = $dailyTotal > 0 ? ($group['daily_kwh'] / $dailyTotal) : (1 / count($values));
            $isLast = $index === $lastIndex;
            $kwh = $isLast ? round($totalKwh - $allocatedKwh, 3) : round($totalKwh * $weight, 3);
            $cost = $isLast ? round($totalCost - $allocatedCost, 2) : round($totalCost * $weight, 2);
            $allocatedKwh += $kwh;
            $allocatedCost += $cost;

            $roomId = $group['room_id'];
            $roomPeopleCount = $this->resolveRoomPeople($roomId, $roomPeople, $peopleCount, count($values));

            $rows[] = [
                'room_id' => $roomId,
                'room_name' => $group['room_name'],
                'appliance_count' => $group['appliance_count'],
                'estimated_daily_kwh' => round((float) $group['daily_kwh'], 3),
                'kwh' => max(0, $kwh),
                'cost' => max(0, $cost),
                'share_percent' => $totalCost > 0 ? round((max(0, $cost) / $totalCost) * 100, 2) : 0.0,
                'people_count' => $roomPeopleCount,
                'share_per_person' => $roomPeopleCount > 0 ? round(max(0, $cost) / $roomPeopleCount, 2) : round(max(0, $cost), 2),
            ];
        }

        $overallPeople = $mode === 'equal_people' ? $peopleCount : array_sum(array_column($rows, 'people_count'));
        $overallPeople = max(1, (int) $overallPeople);
        $overallPerPerson = round($totalCost / $overallPeople, 2);

        if ($mode === 'equal_people') {
            foreach ($rows as &$row) {
                $row['share_per_person_modeled'] = $overallPerPerson;
            }
            unset($row);
        }

        return [
            'property_id' => $property->id,
            'period' => $period,
            'period_label' => $label,
            'mode' => $mode,
            'currency' => $tariff->currency,
            'tariff' => [
                'rate_per_kwh' => $tariff->ratePerKwh,
                'service_charge' => $tariff->serviceCharge,
                'currency' => $tariff->currency,
            ],
            'totals' => [
                'kwh' => $totalKwh,
                'energy_cost' => $energyCost,
                'service_charge' => $serviceCharge,
                'cost' => $totalCost,
                'people_count' => $overallPeople,
                'cost_per_person' => $overallPerPerson,
            ],
            'rooms' => $rows,
            'reconciliation' => [
                'rooms_cost_sum' => round(array_sum(array_column($rows, 'cost')), 2),
                'rooms_kwh_sum' => round(array_sum(array_column($rows, 'kwh')), 3),
                'total_cost' => $totalCost,
                'balanced' => round(array_sum(array_column($rows, 'cost')), 2) === $totalCost,
            ],
        ];
    }

    /**
     * @param array<int|string,mixed> $roomPeople
     */
    private function resolveRoomPeople(?int $roomId, array $roomPeople, int $peopleCount, int $roomCount): int
    {
        if ($roomId !== null) {
            if (array_key_exists($roomId, $roomPeople)) {
                return max(1, (int) $roomPeople[$roomId]);
            }
            $stringKey = (string) $roomId;
            if (array_key_exists($stringKey, $roomPeople)) {
                return max(1, (int) $roomPeople[$stringKey]);
            }
        }

        if ($roomCount > 0) {
            return max(1, (int) ceil($peopleCount / $roomCount));
        }

        return max(1, $peopleCount);
    }
}
