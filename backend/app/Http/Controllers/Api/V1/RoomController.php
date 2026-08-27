<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRoomRequest;
use App\Http\Resources\RoomResource;
use App\Models\Property;
use App\Models\Room;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class RoomController extends Controller
{
    public function index(Request $request, Property $property): ResourceCollection
    {
        return RoomResource::collection(
            $property->rooms()->withCount('appliances')->orderBy('name')->get(),
        );
    }

    public function store(StoreRoomRequest $request, Property $property): JsonResponse
    {
        if (! $property->has_rooms) {
            $property->update(['has_rooms' => true]);
        }

        $room = $property->rooms()->create($request->validated());

        return (new RoomResource($room))->response()->setStatusCode(201);
    }

    public function update(Request $request, Property $property, Room $room): RoomResource
    {
        $room->update($request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'room_type' => ['nullable', 'string', 'max:50'],
            'floor' => ['nullable', 'integer', 'min:-10', 'max:200'],
        ]));

        return new RoomResource($room);
    }

    public function destroy(Property $property, Room $room): JsonResponse
    {
        if ($room->appliances()->exists()) {
            abort(422, 'This room still has appliances. Reassign or delete them first.');
        }

        $room->delete();

        return response()->json(['message' => 'Room deleted.']);
    }
}
