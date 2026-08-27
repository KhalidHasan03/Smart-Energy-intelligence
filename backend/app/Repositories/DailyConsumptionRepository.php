<?php

namespace App\Repositories;

use App\Models\DailyConsumption;
use App\Models\Property;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DailyConsumptionRepository
{
    /**
     * @return Collection<int, DailyConsumption>
     */
    public function getRange(Property $property, Carbon $from, Carbon $to): Collection
    {
        return DailyConsumption::query()
            ->where('property_id', $property->id)
            ->betweenDates($from, $to)
            ->orderBy('date')
            ->get();
    }

    public function upsertDaily(Property $property, Carbon $date, float $kwh, float $cost, string $source): DailyConsumption
    {
        // whereDate keeps the lookup correct on both MySQL and SQLite.
        $row = DailyConsumption::query()
            ->where('property_id', $property->id)
            ->whereDate('date', $date->toDateString())
            ->first();

        $attributes = [
            'total_kwh' => round($kwh, 3),
            'total_cost' => round($cost, 2),
            'source' => $source,
        ];

        if ($row) {
            $row->update($attributes);

            return $row;
        }

        return DailyConsumption::create([
            'property_id' => $property->id,
            'date' => $date->toDateString(),
            ...$attributes,
        ]);
    }

    public function monthlyTotals(int $propertyId, int $year): array
    {
        $monthExpr = $this->monthExpression();

        return DailyConsumption::query()
            ->where('property_id', $propertyId)
            ->whereYear('date', $year)
            ->selectRaw("{$monthExpr} as month, SUM(total_kwh) as kwh, SUM(total_cost) as cost")
            ->groupByRaw($monthExpr)
            ->orderBy('month')
            ->get()
            ->map(fn ($row) => [
                'month' => (int) $row->month,
                'kwh' => round((float) $row->kwh, 3),
                'cost' => round((float) $row->cost, 2),
            ])
            ->toArray();
    }

    /**
     * Years that actually contain consumption data for a property,
     * newest first (always includes the current year).
     */
    public function availableYears(int $propertyId): array
    {
        $expr = DB::connection()->getDriverName() === 'sqlite'
            ? "CAST(strftime('%Y', date) AS INTEGER)"
            : 'YEAR(date)';

        return DailyConsumption::query()
            ->where('property_id', $propertyId)
            ->selectRaw("DISTINCT {$expr} as y")
            ->orderByDesc('y')
            ->pluck('y')
            ->map(fn ($y) => (int) $y)
            ->push((int) now()->year)
            ->unique()
            ->sortDesc()
            ->values()
            ->toArray();
    }

    private function monthExpression(): string
    {
        return DB::connection()->getDriverName() === 'sqlite'
            ? "CAST(strftime('%m', date) AS INTEGER)"
            : 'MONTH(date)';
    }

    public function trailingAverageKwh(int $propertyId, Carbon $before, int $days): ?float
    {
        $avg = DailyConsumption::query()
            ->where('property_id', $propertyId)
            ->betweenDates($before->copy()->subDays($days), $before)
            ->average('total_kwh');

        return $avg !== null ? (float) $avg : null;
    }
}
