<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\PropertyResource;
use App\Models\Property;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class PropertyController extends Controller
{
    public function index(Request $request): ResourceCollection
    {
        $properties = Property::query()
            ->with('user:id,name,email')
            ->withCount(['rooms', 'appliances'])
            ->when($request->query('type'), fn ($q, $type) => $q->where('type', $type))
            ->latest()
            ->paginate((int) $request->query('per_page', 15));

        return PropertyResource::collection($properties);
    }

    public function show(Property $property): PropertyResource
    {
        return new PropertyResource(
            $property->load('user:id,name,email')->loadCount(['rooms', 'appliances']),
        );
    }

    public function destroy(Property $property)
    {
        $property->delete();

        return response()->json(['message' => 'Property deleted.']);
    }
}
