<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Billing\BillingService;
use App\Domain\Consumption\ConsumptionCalculator;
use App\Http\Controllers\Controller;
use App\Http\Resources\AlertResource;
use App\Http\Resources\PropertyResource;
use App\Models\DailyConsumption;
use App\Models\Recommendation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function __construct(
        private readonly BillingService $billing,
        private readonly ConsumptionCalculator $calculator,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $properties = $user->properties()->active()->withCount('appliances')->get();

        if ($properties->isEmpty()) {
            return response()->json([
                'has_properties' => false,
                'properties' => [],
                'totals' => null,
                'unread_alerts' => 0,
                'new_recommendations' => 0,
            ]);
        }

        $today = now()->startOfDay();
        $monthStart = now()->startOfMonth();
        $lastMonth = now()->subMonthNoOverflow();

        $propertySummaries = [];
        $totalTodayKwh = 0.0;
        $totalMonthKwh = 0.0;
        $totalMonthCost = 0.0;
        $totalProjectedCost = 0.0;
        $totalLastMonthKwh = 0.0;

        foreach ($properties as $property) {
            $monthBill = $this->billing->buildBill($property, $monthStart->toDateString(), $today->toDateString());
            $projectedBill = $this->billing->projectCurrentMonthBill($property);

            $lastMonthBill = $this->billing->buildBill(
                $property,
                $lastMonth->copy()->startOfMonth()->toDateString(),
                $lastMonth->copy()->endOfMonth()->toDateString(),
            );

            $todayKwh = (float) ($property->dailyConsumptions()
                ->whereDate('date', $today)
                ->value('total_kwh') ?? 0);

            $totalTodayKwh += $todayKwh;
            $totalMonthKwh += $monthBill['kwh'];
            $totalMonthCost += $monthBill['total'];
            $totalProjectedCost += $projectedBill['total'];
            $totalLastMonthKwh += $lastMonthBill['kwh'];

            $propertySummaries[] = [
                'property' => new PropertyResource($property),
                'currency' => $this->billing->resolveTariff($property)->currency,
                'today_kwh' => round($todayKwh, 3),
                'current_month_kwh' => $monthBill['kwh'],
                'current_month_cost' => $monthBill['total'],
                'projected_month_cost' => $projectedBill['total'],
                'last_month_kwh' => $lastMonthBill['kwh'],
            ];
        }

        // 30-day combined trend across all properties, with additive provenance breakdown.
        $propertyIds = $properties->pluck('id')->all();
        $trendRows = DailyConsumption::query()
            ->whereIn('property_id', $propertyIds)
            ->whereDate('date', '>=', Carbon::today()->subDays(29)->toDateString())
            ->whereDate('date', '<=', Carbon::today()->toDateString())
            ->get(['date', 'source', 'total_kwh']);

        $trend = collect(range(29, 0))->map(function (int $i) use ($trendRows) {
            $date = Carbon::today()->subDays($i)->toDateString();
            $rows = $trendRows->filter(fn ($row) => Carbon::parse($row->date)->toDateString() === $date);
            $kwh = round((float) $rows->sum('total_kwh'), 3);
            $metered = round((float) $rows->where('source', 'meter_reading')->sum('total_kwh'), 3);
            $estimated = round((float) $rows->where('source', 'appliance_estimate')->sum('total_kwh'), 3);
            $sources = $rows->pluck('source')->unique()->values()->all();
            $source = match (true) {
                count($sources) > 1 => 'mixed',
                count($sources) === 1 => $sources[0],
                default => null,
            };

            return [
                'date' => $date,
                'kwh' => $kwh,
                'source' => $source,
                'metered_kwh' => $metered,
                'estimated_kwh' => $estimated,
            ];
        });

        $trendDetailed = $trend->map(fn ($point) => [
            'date' => $point['date'],
            'kwh' => $point['kwh'],
            'source' => $point['source'],
            'metered_kwh' => $point['metered_kwh'],
            'estimated_kwh' => $point['estimated_kwh'],
        ])->values()->all();

        $avg7Kwh = round((float) collect(range(1, 7))->avg(function (int $i) use ($trendRows) {
            $date = Carbon::today()->subDays($i)->toDateString();
            return (float) $trendRows
                ->filter(fn ($row) => Carbon::parse($row->date)->toDateString() === $date)
                ->sum('total_kwh');
        }), 3);
        $todayKwhTotal = round($totalTodayKwh, 3);
        $todayDeltaPercent = $avg7Kwh > 0
            ? round((($todayKwhTotal - $avg7Kwh) / $avg7Kwh) * 100, 1)
            : null;

        // Appliance-wise usage across all user properties.
        $breakdown = [];
        foreach ($properties as $property) {
            foreach ($this->calculator->categoryBreakdown($property) as $category) {
                $key = $category['category'] ?? 'Other';
                $breakdown[$key] ??= ['category' => $key, 'color' => $category['color'], 'daily_kwh' => 0.0];
                $breakdown[$key]['daily_kwh'] += $category['daily_kwh'];
            }
        }
        $breakdown = array_values(collect($breakdown)->sortByDesc('daily_kwh')->values()->all());

        $alerts = AlertResource::collection(
            $user->alerts()->with('property:id,name')->whereNull('read_at')->latest('triggered_at')->limit(5)->get(),
        )->resolve();

        $momChange = $totalLastMonthKwh > 0
            ? round((($totalMonthKwh - $totalLastMonthKwh) / $totalLastMonthKwh) * 100)
            : null;

        $primaryTariff = $properties->isNotEmpty()
            ? $this->billing->resolveTariff($properties->first())
            : null;
        $currency = $propertySummaries[0]['currency'] ?? 'USD';

        $activeRecommendations = Recommendation::query()
            ->whereIn('property_id', $propertyIds)
            ->whereIn('status', ['new', 'viewed'])
            ->orderByRaw("CASE priority WHEN 'high' THEN 0 WHEN 'medium' THEN 1 ELSE 2 END")
            ->orderByDesc('generated_at')
            ->get();

        $potentialKwh = round((float) $activeRecommendations->sum('estimated_monthly_savings_kwh'), 2);
        $potentialMoney = $primaryTariff
            ? round($potentialKwh * $primaryTariff->ratePerKwh, 2)
            : 0.0;

        $topRecommendations = $activeRecommendations->take(3)->map(fn (Recommendation $rec) => [
            'id' => $rec->id,
            'property_id' => $rec->property_id,
            'rule_key' => $rec->rule_key,
            'title' => $rec->title,
            'category' => $rec->category,
            'priority' => $rec->priority,
            'estimated_monthly_savings_kwh' => (float) $rec->estimated_monthly_savings_kwh,
        ])->values()->all();

        return response()->json([
            'has_properties' => true,
            'properties' => $propertySummaries,
            'totals' => [
                'today_kwh' => round($totalTodayKwh, 3),
                'current_month_kwh' => round($totalMonthKwh, 3),
                'current_month_cost' => round($totalMonthCost, 2),
                'projected_month_cost' => round($totalProjectedCost, 2),
                'last_month_kwh' => round($totalLastMonthKwh, 3),
                'month_over_month_change_percent' => $momChange,
                'primary_currency' => $currency,
            ],
            'trend_30d' => $trend->map(fn ($point) => ['date' => $point['date'], 'kwh' => $point['kwh']])->values()->all(),
            'trend_30d_detailed' => $trendDetailed,
            'today_vs_7day_avg' => [
                'today' => $todayKwhTotal,
                'avg7' => $avg7Kwh,
                'delta_percent' => $todayDeltaPercent,
            ],
            'potential_savings' => [
                'kwh' => $potentialKwh,
                'money' => $potentialMoney,
                'currency' => $primaryTariff?->currency ?? $currency,
            ],
            'top_recommendations' => $topRecommendations,
            'appliance_breakdown' => $breakdown,
            'recent_alerts' => $alerts,
            'unread_alerts' => $user->alerts()->whereNull('read_at')->count(),
            'new_recommendations' => $user->properties()
                ->withCount(['recommendations as new_recommendations_count' => fn ($q) => $q->where('status', 'new')])
                ->get()
                ->sum('new_recommendations_count'),
        ]);
    }
}
