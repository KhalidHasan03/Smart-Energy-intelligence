<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Billing\BillingService;
use App\Domain\Recommendations\RecommendationEngine;
use App\Http\Controllers\Controller;
use App\Http\Resources\RecommendationResource;
use App\Models\Property;
use App\Models\Recommendation;
use App\Support\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Illuminate\Validation\Rule;

class RecommendationController extends Controller
{
    public function __construct(
        private readonly RecommendationEngine $engine,
        private readonly BillingService $billing,
    ) {
    }

    public function index(Request $request, Property $property): ResourceCollection
    {
        return RecommendationResource::collection(
            $property->recommendations()
                ->whereIn('status', ['new', 'viewed'])
                ->orderByDesc('priority')
                ->orderByDesc('generated_at')
                ->get(),
        );
    }

    public function generate(Request $request, Property $property)
    {
        if (! $request->user()->isAdmin() && $property->user_id !== $request->user()->id) {
            abort(403, 'This action is unauthorized.');
        }

        $created = $this->engine->generate($property);

        return response()->json([
            'message' => count($created) > 0
                ? count($created).' new recommendation(s) generated.'
                : 'No new recommendations at this time.',
            'created' => RecommendationResource::collection(collect($created))->resolve(),
        ]);
    }

    public function update(Request $request, Recommendation $recommendation): RecommendationResource
    {
        $property = $recommendation->property;
        if (! $property || (! $request->user()->isAdmin() && $property->user_id !== $request->user()->id)) {
            abort(403, 'This action is unauthorized.');
        }

        $data = $request->validate([
            'status' => ['required', Rule::in(['viewed', 'dismissed', 'completed'])],
        ]);

        $update = [
            ...$data,
            'resolved_at' => in_array($data['status'], ['dismissed', 'completed'], true) ? now() : null,
        ];

        if ($data['status'] === 'completed') {
            $update = [...$update, ...$this->appliedSnapshot($recommendation)];
        }

        $recommendation->update($update);

        return new RecommendationResource($recommendation->fresh());
    }

    public function apply(Request $request, Recommendation $recommendation): RecommendationResource
    {
        $property = $recommendation->property;
        if (! $property || (! $request->user()->isAdmin() && $property->user_id !== $request->user()->id)) {
            abort(403, 'This action is unauthorized.');
        }

        $recommendation->update([
            'status' => 'completed',
            'resolved_at' => now(),
            ...$this->appliedSnapshot($recommendation),
        ]);

        return new RecommendationResource($recommendation->fresh());
    }

    public function summary(Request $request, Property $property): JsonResponse
    {
        if (! $request->user()->isAdmin() && $property->user_id !== $request->user()->id) {
            abort(403, 'This action is unauthorized.');
        }

        $items = $property->recommendations()->get();
        $applied = $items->where('status', 'completed')->filter(fn ($r) => $r->applied_at !== null);
        $currency = $applied->first()?->currency ?? $this->billing->resolveTariff($property)->currency;

        $estimatedKwh = round((float) $applied->sum(fn ($r) => (float) ($r->applied_savings_kwh ?? $r->estimated_monthly_savings_kwh)), 2);
        $estimatedMoney = round((float) $applied->sum(fn ($r) => (float) ($r->applied_savings_money ?? 0)), 2);

        return response()->json([
            'data' => [
                'applied_count' => $applied->count(),
                'active_count' => $items->whereIn('status', ['new', 'viewed'])->count(),
                'estimated_monthly_savings_kwh' => $estimatedKwh,
                'estimated_monthly_savings_money' => $estimatedMoney,
                'co2_kg_saved' => round((float) $applied->sum(fn ($r) => (float) ($r->co2_kg_saved ?? 0)), 2),
                'currency' => $currency,
                'property_id' => $property->id,
            ],
        ]);
    }

    private function appliedSnapshot(Recommendation $recommendation): array
    {
        $tariff = $this->billing->resolveTariff($recommendation->property);
        $kwh = (float) $recommendation->estimated_monthly_savings_kwh;
        $co2Factor = (float) Setting::get('co2_kg_per_kwh', 0.62);

        return [
            'applied_at' => now(),
            'applied_savings_kwh' => round($kwh, 2),
            'applied_savings_money' => round($kwh * $tariff->ratePerKwh, 2),
            'currency' => $tariff->currency,
            'co2_kg_saved' => round($kwh * $co2Factor, 2),
        ];
    }

    public function impact(Request $request, Property $property): JsonResponse
    {
        if (! $request->user()->isAdmin() && $property->user_id !== $request->user()->id) {
            abort(403, 'This action is unauthorized.');
        }

        $items = $property->recommendations()->get();
        $applied = $items->where('status', 'completed')->filter(fn ($r) => $r->applied_at !== null);
        $currency = $applied->first()?->currency ?? $this->billing->resolveTariff($property)->currency;

        $totalKwh = round((float) $applied->sum(fn ($r) => (float) ($r->applied_savings_kwh ?? $r->estimated_monthly_savings_kwh)), 2);
        $totalMoney = round((float) $applied->sum(fn ($r) => (float) ($r->applied_savings_money ?? 0)), 2);
        $totalCo2 = round((float) $applied->sum(fn ($r) => (float) ($r->co2_kg_saved ?? 0)), 2);

        return response()->json([
            'data' => [
                'property_id' => $property->id,
                'currency' => $currency,
                'counts' => [
                    'total' => $items->count(),
                    'new' => $items->where('status', 'new')->count(),
                    'viewed' => $items->where('status', 'viewed')->count(),
                    'dismissed' => $items->where('status', 'dismissed')->count(),
                    'completed' => $items->where('status', 'completed')->count(),
                    'applied' => $applied->count(),
                ],
                'potential' => [
                    'kwh' => round((float) $items->whereIn('status', ['new', 'viewed'])->sum('estimated_monthly_savings_kwh'), 2),
                ],
                'realized' => [
                    'kwh' => $totalKwh,
                    'money' => $totalMoney,
                    'co2_kg' => $totalCo2,
                ],
            ],
        ]);
    }

}
