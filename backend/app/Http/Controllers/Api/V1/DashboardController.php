<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Billing\BillingService;
use App\Domain\Consumption\ConsumptionCalculator;
use App\Http\Controllers\Controller;
use App\Http\Resources\AlertResource;
use App\Http\Resources\PropertyResource;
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

        // 30-day combined trend across all properties.
        $trend = collect(range(29, 0))->map(function (int $i) use ($user) {
            $date = Carbon::today()->subDays($i);

            $kwh = $user->properties()->active()
                ->with(['dailyConsumptions' => fn ($q) => $q->whereDate('date', $date)])
                ->get()
                ->sum(fn ($p) => (float) $p->dailyConsumptions->sum('total_kwh'));

            return [
                'date' => $date->toDateString(),
                'kwh' => round($kwh, 3),
            ];
        });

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
                'primary_currency' => $propertySummaries[0]['currency'] ?? 'USD',
            ],
            'trend_30d' => $trend,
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
