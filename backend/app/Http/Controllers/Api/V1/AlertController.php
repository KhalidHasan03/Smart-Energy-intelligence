<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\AlertResource;
use App\Models\Alert;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class AlertController extends Controller
{
    public function index(Request $request): ResourceCollection
    {
        $alerts = Alert::query()
            ->where('user_id', $request->user()->id)
            ->with('property:id,name')
            ->when($request->query('unread') === '1', fn ($q) => $q->whereNull('read_at'))
            ->latest('triggered_at')
            ->limit((int) ($request->query('limit', 50)))
            ->get();

        return AlertResource::collection($alerts);
    }

    public function markRead(Request $request, Alert $alert): AlertResource
    {
        if ($alert->user_id !== $request->user()->id) {
            abort(403, 'This action is unauthorized.');
        }

        $alert->update(['read_at' => now()]);

        return new AlertResource($alert);
    }

    public function markAllRead(Request $request): JsonResponse
    {
        $request->user()->alerts()->whereNull('read_at')->update(['read_at' => now()]);

        return response()->json(['message' => 'All alerts marked as read.']);
    }
}
