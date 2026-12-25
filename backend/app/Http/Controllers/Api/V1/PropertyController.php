<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Billing\BillingService;
use App\Http\Controllers\Controller;
use App\Http\Requests\StorePropertyRequest;
use App\Http\Requests\UpdatePropertyRequest;
use App\Http\Resources\DailyConsumptionResource;
use App\Http\Resources\PropertyResource;
use App\Models\Property;
use App\Repositories\DailyConsumptionRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class PropertyController extends Controller
{
    public function __construct(
        private readonly BillingService $billing,
        private readonly DailyConsumptionRepository $consumptions,
    ) {
    }

    public function index(Request $request): ResourceCollection
    {
        $properties = Property::query()
            ->when(! $request->user()->isAdmin(), fn ($q) => $q->where('user_id', $request->user()->id))
            ->withCount(['rooms', 'appliances'])
            ->latest()
            ->get();

        return PropertyResource::collection($properties);
    }

    public function store(StorePropertyRequest $request): JsonResponse
    {
        $property = $request->user()->properties()->create([
            ...$request->validated(),
            'currency' => strtoupper($request->validated('currency') ?? 'USD'),
        ]);

        if ($rate = $request->input('initial_tariff_rate')) {
            $property->tariffs()->create([
                'rate_per_kwh' => (float) $rate,
                'service_charge' => (float) ($request->input('initial_service_charge') ?? 0),
                'currency' => $property->currency,
                'effective_from' => now()->toDateString(),
            ]);
        }

        return (new PropertyResource($property))->response()->setStatusCode(201);
    }

    public function show(Request $request, Property $property): PropertyResource
    {
        $this->authorizeProperty($request, $property);

        return new PropertyResource(
            $property->loadCount(['rooms', 'appliances'])->load('tariffs'),
        );
    }

    public function update(UpdatePropertyRequest $request, Property $property): PropertyResource
    {
        $this->authorizeProperty($request, $property);

        $data = collect($request->validated())->except('currency')->all();
        if ($request->validated('currency')) {
            $data['currency'] = strtoupper($request->validated('currency'));
        }

        $property->update($data);

        return new PropertyResource($property);
    }

    public function destroy(Request $request, Property $property): JsonResponse
    {
        $this->authorizeProperty($request, $property);

        $property->delete();

        return response()->json(['message' => 'Property deleted.']);
    }

    /**
     * Overview: current month usage + bill + projection + tariff.
     */
    public function summary(Request $request, Property $property): JsonResponse
    {
        $this->authorizeProperty($request, $property);

        $snapshot = $this->billing->resolveTariff($property);
        $monthBill = $this->billing->buildBill(
            $property,
            now()->startOfMonth()->toDateString(),
            now()->toDateString(),
        );

        $lastMonth = now()->subMonthNoOverflow();
        $lastMonthBill = $this->billing->buildBill(
            $property,
            $lastMonth->startOfMonth()->toDateString(),
            $lastMonth->endOfMonth()->toDateString(),
        );

        return response()->json([
            'property' => new PropertyResource($property),
            'tariff' => [
                'rate_per_kwh' => $snapshot->ratePerKwh,
                'service_charge' => $snapshot->serviceCharge,
                'currency' => $snapshot->currency,
                'is_default' => $snapshot->isDefault,
            ],
            'current_month' => $monthBill,
            'projected_month' => $this->billing->projectCurrentMonthBill($property),
            'last_month' => $lastMonthBill,
            'today_kwh' => (float) ($property->dailyConsumptions()
                ->whereDate('date', today())
                ->value('total_kwh') ?? 0),
        ]);
    }

    /**
     * Daily consumption series with grouping support.
     */
    public function consumption(Request $request, Property $property): JsonResponse
    {
        $this->authorizeProperty($request, $property);

        $from = $request->date('from') ?? now()->subDays(30)->startOfDay();
        $to = $request->date('to') ?? now()->endOfDay();
        $groupBy = in_array($request->query('group_by'), ['day', 'month']) ? $request->query('group_by') : 'day';

        if ($groupBy === 'month') {
            $rows = $this->consumptions->monthlyTotals($property->id, $from->year);
            $rows = array_values(array_filter(
                $rows,
                fn (array $row) => $row['month'] >= $from->month && ($from->year < $to->year || $row['month'] <= $to->month),
            ));
        } else {
            $rows = DailyConsumptionResource::collection(
                $this->consumptions->getRange($property, $from, $to),
            )->resolve();
        }

        return response()->json([
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'group_by' => $groupBy,
            'data' => $rows,
        ]);
    }

    /**
     * Monthly bill history for a given year.
     */
    public function bills(Request $request, Property $property): JsonResponse
    {
        $this->authorizeProperty($request, $property);

        $year = (int) ($request->query('year') ?: now()->year);

        $months = $this->consumptions->monthlyTotals($property->id, $year);
        $snapshot = $this->billing->resolveTariff($property);

        return response()->json([
            'year' => $year,
            // Years with real data — drives the frontend year selector dynamically.
            'available_years' => $this->consumptions->availableYears($property->id),
            'currency' => $snapshot->currency,
            'months' => collect(range(1, 12))->map(function (int $month) use ($months, $snapshot) {
                $found = collect($months)->firstWhere('month', $month);
                $kwh = $found['kwh'] ?? null;
                $energyCost = $found['cost'] ?? null;

                return [
                    'month' => $month,
                    'kwh' => $kwh !== null ? round($kwh, 3) : null,
                    'energy_cost' => $energyCost !== null ? round((float) $energyCost, 2) : null,
                    'service_charge' => $snapshot->serviceCharge,
                    'total' => $energyCost !== null ? round((float) $energyCost + $snapshot->serviceCharge, 2) : null,
                ];
            })->values(),
        ]);
    }

    /**
     * Stream monthly bill history as CSV.
     */
    public function exportBills(Request $request, Property $property)
    {
        $this->authorizeProperty($request, $property);

        $year = (int) ($request->query('year') ?: now()->year);
        $months = $this->consumptions->monthlyTotals($property->id, $year);
        $snapshot = $this->billing->resolveTariff($property);

        $filename = "bills-{$property->id}-{$year}.csv";

        return response()->streamDownload(function () use ($months, $year, $snapshot) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Month', 'kWh', 'Energy Cost', 'Service Charge', 'Total', 'Currency']);

            foreach (range(1, 12) as $month) {
                $found = collect($months)->firstWhere('month', $month);
                $energyCost = $found['cost'] ?? null;

                fputcsv($out, [
                    date('F', mktime(0, 0, 0, $month, 1)),
                    $found['kwh'] ?? '',
                    $energyCost !== null ? round((float) $energyCost, 2) : '',
                    $snapshot->serviceCharge,
                    $energyCost !== null ? round((float) $energyCost + $snapshot->serviceCharge, 2) : '',
                    $snapshot->currency,
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv',
        ]);
    }

    private function authorizeProperty(Request $request, Property $property): void
    {
        if (! $request->user()->isAdmin() && $property->user_id !== $request->user()->id) {
            abort(403, 'This action is unauthorized.');
        }
    }
}
