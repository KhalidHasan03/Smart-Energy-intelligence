<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Billing\BillSimulatorService;
use App\Http\Controllers\Controller;
use App\Http\Requests\SimulateBillRequest;
use App\Models\Property;
use Illuminate\Http\JsonResponse;

class BillSimulatorController extends Controller
{
    public function __construct(
        private readonly BillSimulatorService $simulator,
    ) {
    }

    public function simulate(SimulateBillRequest $request, Property $property): JsonResponse
    {
        $result = $this->simulator->simulate($property, $request->validated('overrides', []));

        return response()->json(['data' => $result]);
    }
}
