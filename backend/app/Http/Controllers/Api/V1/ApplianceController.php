<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Consumption\ConsumptionService;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreApplianceRequest;
use App\Http\Requests\UpdateApplianceRequest;
use App\Http\Resources\ApplianceResource;
use App\Models\Appliance;
use App\Models\Property;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class ApplianceController extends Controller
{
    public function __construct(
        private readonly ConsumptionService $consumptionService,
    ) {
    }

    public function index(Request $request, Property $property): ResourceCollection
    {
        $query = $property->appliances()
            ->with(['category:id,name,slug,color', 'room:id,property_id,name'])
            ->orderBy('name');

        if ($roomId = $request->query('room_id')) {
            $query->where('room_id', $roomId);
        }

        if ($categoryId = $request->query('appliance_category_id')) {
            $query->where('appliance_category_id', $categoryId);
        }

        return ApplianceResource::collection($query->get());
    }

    public function store(StoreApplianceRequest $request, Property $property): JsonResponse
    {
        $appliance = $property->appliances()->create($request->validated());

        $this->consumptionService->recomputeFromToday($property);

        return (new ApplianceResource($appliance->load(['category', 'room'])))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateApplianceRequest $request, Property $property, Appliance $appliance): ApplianceResource
    {
        $wasActive = $appliance->is_active;
        $appliance->update($request->validated());

        if ($wasActive || $appliance->is_active) {
            $this->consumptionService->recomputeFromToday($property);
        }

        return new ApplianceResource($appliance->load(['category', 'room']));
    }

    public function toggle(Request $request, Property $property, Appliance $appliance): ApplianceResource
    {
        if (! $request->user()->isAdmin() && $property->user_id !== $request->user()->id) {
            abort(403, 'This action is unauthorized.');
        }

        $appliance->update(['is_active' => ! $appliance->is_active]);
        $this->consumptionService->recomputeFromToday($property);

        return new ApplianceResource($appliance->load(['category', 'room']));
    }

    public function destroy(Request $request, Property $property, Appliance $appliance): JsonResponse
    {
        if ($appliance->property_id !== $property->id) {
            abort(404);
        }

        if (! $request->user()->isAdmin() && $property->user_id !== $request->user()->id) {
            abort(403, 'This action is unauthorized.');
        }

        $appliance->delete();
        $this->consumptionService->recomputeFromToday($property);

        return response()->json(['message' => 'Appliance deleted.']);
    }
}
