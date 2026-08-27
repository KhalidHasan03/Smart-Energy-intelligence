<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Recommendations\RecommendationEngine;
use App\Http\Controllers\Controller;
use App\Http\Resources\RecommendationResource;
use App\Models\Property;
use App\Models\Recommendation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Illuminate\Validation\Rule;

class RecommendationController extends Controller
{
    public function __construct(
        private readonly RecommendationEngine $engine,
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

    public function update(Request $request, Property $property, Recommendation $recommendation): RecommendationResource
    {
        if ($recommendation->property_id !== $property->id
            || (! $request->user()->isAdmin() && $property->user_id !== $request->user()->id)) {
            abort(403, 'This action is unauthorized.');
        }

        $data = $request->validate([
            'status' => ['required', Rule::in(['viewed', 'dismissed', 'completed'])],
        ]);

        $recommendation->update([...$data, 'resolved_at' => in_array($data['status'], ['dismissed', 'completed']) ? now() : null]);

        return new RecommendationResource($recommendation);
    }
}
