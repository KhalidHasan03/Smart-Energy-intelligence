<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Domain\Billing\BillingService;
use App\Http\Controllers\Controller;
use App\Models\ApplianceCategory;
use App\Models\DailyConsumption;
use App\Models\Property;
use App\Models\Recommendation;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class AnalyticsController extends Controller
{
    public function index(): JsonResponse
    {
        $now = now();
        $monthStart = $now->copy()->startOfMonth();
        $lastMonthStart = $now->copy()->subMonthNoOverflow()->startOfMonth();

        $totals = [
            'users' => User::count(),
            'new_users_this_month' => User::where('created_at', '>=', $monthStart)->count(),
            'properties' => Property::count(),
            'properties_by_type' => Property::query()
                ->select('type', DB::raw('COUNT(*) as count'))
                ->groupBy('type')
                ->pluck('count', 'type'),
            'active_appliances' => DB::table('appliances')->where('is_active', true)->count(),
        ];

        $systemKwhThisMonth = round((float) DailyConsumption::whereBetween('date', [$monthStart, $now])->sum('total_kwh'), 3);
        $systemKwhLastMonth = round(
            (float) DailyConsumption::whereBetween('date', [$lastMonthStart, $lastMonthStart->copy()->endOfMonth()])->sum('total_kwh'),
            3,
        );

        $topProperties = Property::query()
            ->join('daily_consumptions', 'daily_consumptions.property_id', '=', 'properties.id')
            ->whereBetween('daily_consumptions.date', [$monthStart, $now])
            ->groupBy('properties.id', 'properties.name')
            ->selectRaw('properties.id, properties.name, SUM(daily_consumptions.total_kwh) as kwh')
            ->orderByDesc('kwh')
            ->limit(5)
            ->get()
            ->map(fn ($row) => [
                'id' => $row->id,
                'name' => $row->name,
                'kwh' => round((float) $row->kwh, 3),
            ]);

        $platformTrend = collect(range(29, 0))->map(function (int $i) {
            $date = today()->subDays($i)->toDateString();

            return [
                'date' => $date,
                'kwh' => round((float) DailyConsumption::whereDate('date', $date)->sum('total_kwh'), 3),
            ];
        });

        $applianceMix = ApplianceCategory::query()
            ->join('appliances', 'appliances.appliance_category_id', '=', 'appliance_categories.id')
            ->where('appliances.is_active', true)
            ->selectRaw('appliance_categories.name as category, appliance_categories.color,
                SUM(appliances.wattage * appliances.quantity * appliances.avg_hours_per_day / 1000) as daily_kwh')
            ->groupBy('appliance_categories.name', 'appliance_categories.color')
            ->orderByDesc('daily_kwh')
            ->get()
            ->map(fn ($row) => [
                'category' => $row->category,
                'color' => $row->color,
                'daily_kwh' => round((float) $row->daily_kwh, 3),
            ]);

        return response()->json([
            'totals' => $totals,
            'consumption' => [
                'this_month_kwh' => $systemKwhThisMonth,
                'last_month_kwh' => $systemKwhLastMonth,
                'change_percent' => $systemKwhLastMonth > 0
                    ? round((($systemKwhThisMonth - $systemKwhLastMonth) / $systemKwhLastMonth) * 100)
                    : null,
            ],
            'top_properties' => $topProperties,
            'platform_trend_30d' => $platformTrend,
            'appliance_mix_by_category' => $applianceMix,
            'recommendations_generated' => Recommendation::count(),
            'recommendations_completed' => Recommendation::where('status', 'completed')->count(),
        ]);
    }
}
