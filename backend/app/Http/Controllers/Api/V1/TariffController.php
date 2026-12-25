<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Consumption\ConsumptionService;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTariffRequest;
use App\Http\Resources\TariffResource;
use App\Models\Property;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class TariffController extends Controller
{
    public function __construct(
        private readonly ConsumptionService $consumptionService,
    ) {
    }

    public function index(Request $request, Property $property): ResourceCollection
    {
        return TariffResource::collection(
            $property->tariffs()->orderByDesc('effective_from')->get(),
        );
    }

    public function store(StoreTariffRequest $request, Property $property): JsonResponse
    {
        if (! $request->user()->isAdmin() && $property->user_id !== $request->user()->id) {
            abort(403, 'This action is unauthorized.');
        }

        $data = [
            ...$request->validated(),
            'currency' => strtoupper($request->validated('currency') ?? $property->currency),
            'service_charge' => (float) ($request->validated('service_charge') ?? 0),
        ];

        $tariff = $property->tariffs()->create($data);

        // Re-price consumption from the effective date with the new rate.
        if ($tariff->effective_from->lte(now())) {
            $this->consumptionService->recomputeEstimates(
                $property,
                max($tariff->effective_from->copy(), now()->subMonths(12)),
                now(),
            );
        }

        return (new TariffResource($tariff))->response()->setStatusCode(201);
    }
}
