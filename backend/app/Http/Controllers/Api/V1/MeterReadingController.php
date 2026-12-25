<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Billing\BillingService;
use App\Domain\Consumption\ConsumptionService;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMeterReadingRequest;
use App\Http\Resources\MeterReadingResource;
use App\Models\Property;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class MeterReadingController extends Controller
{
    public function __construct(
        private readonly ConsumptionService $consumptionService,
        private readonly BillingService $billing,
    ) {
    }

    public function index(Request $request, Property $property): ResourceCollection
    {
        return MeterReadingResource::collection(
            $property->meterReadings()
                ->orderByDesc('reading_date')
                ->limit((int) ($request->query('limit', 50)))
                ->get(),
        );
    }

    public function store(StoreMeterReadingRequest $request, Property $property): JsonResponse
    {
        if (! $request->user()->isAdmin() && $property->user_id !== $request->user()->id) {
            abort(403, 'This action is unauthorized.');
        }

        $lastValue = $property->meterReadings()
            ->orderByDesc('reading_date')
            ->value('reading_value');

        if ($lastValue !== null && (float) $request->validated('reading_value') < (float) $lastValue) {
            abort(422, sprintf(
                'Reading (%s) cannot be lower than the last recorded reading (%.2f). Meters only move forward.',
                $request->validated('reading_value'),
                (float) $lastValue,
            ));
        }

        $reading = $property->meterReadings()->make($request->validated());
        $reading = $this->consumptionService->applyMeterReading($property, $reading);

        return (new MeterReadingResource($reading))->response()->setStatusCode(201);
    }
}
