<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ApplianceCategoryResource;
use App\Models\ApplianceCategory;
use Illuminate\Http\Resources\Json\ResourceCollection;

class ApplianceCategoryController extends Controller
{
    public function index(): ResourceCollection
    {
        return ApplianceCategoryResource::collection(
            ApplianceCategory::query()->where('is_active', true)->orderBy('name')->get(),
        );
    }
}
