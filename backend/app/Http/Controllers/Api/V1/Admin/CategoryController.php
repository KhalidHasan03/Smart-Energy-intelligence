<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\ApplianceCategoryResource;
use App\Models\ApplianceCategory;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class CategoryController extends Controller
{
    public function index(): ResourceCollection
    {
        return ApplianceCategoryResource::collection(
            ApplianceCategory::query()->withCount('appliances')->orderBy('name')->get(),
        );
    }

    public function store(Request $request)
    {
        $category = ApplianceCategory::create($this->validated($request));

        return (new ApplianceCategoryResource($category))->response()->setStatusCode(201);
    }

    public function update(Request $request, ApplianceCategory $category): ApplianceCategoryResource
    {
        $category->update($this->validated($request, $category->id));

        return new ApplianceCategoryResource($category);
    }

    public function destroy(ApplianceCategory $category)
    {
        if ($category->appliances()->exists()) {
            // Soft-disable instead of hard delete to preserve referential history.
            $category->update(['is_active' => false]);

            return response()->json([
                'message' => 'Category is in use by appliances and has been deactivated instead of deleted.',
                'deactivated' => true,
            ]);
        }

        $category->delete();

        return response()->json(['message' => 'Category deleted.', 'deactivated' => false]);
    }

    private function validated(Request $request, ?int $id = null): array
    {
        $isUpdate = $id !== null;
        $unique = $id ? "unique:appliance_categories,name,{$id}" : 'unique:appliance_categories,name';

        return $request->validate([
            'name' => [$isUpdate ? 'sometimes' : 'required', 'string', 'max:100'],
            'slug' => [$isUpdate ? 'sometimes' : 'required', 'string', 'max:100', 'alpha_dash', $unique],
            'icon' => ['nullable', 'string', 'max:50'],
            'color' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
    }
}
