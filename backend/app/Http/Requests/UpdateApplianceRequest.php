<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateApplianceRequest extends FormRequest
{
    public function authorize(): bool
    {
        $appliance = $this->route('appliance');

        return $this->user()->isAdmin()
            || $appliance?->property?->user_id === $this->user()->id;
    }

    public function rules(): array
    {
        $propertyId = $this->route('property')?->id ?? $this->route('appliance')?->property_id;

        return [
            'appliance_category_id' => ['sometimes', 'integer', 'exists:appliance_categories,id'],
            'room_id' => [
                'nullable',
                'integer',
                Rule::exists('rooms', 'id')->where('property_id', $propertyId),
            ],
            'name' => ['sometimes', 'string', 'max:255'],
            'brand' => ['nullable', 'string', 'max:100'],
            'model' => ['nullable', 'string', 'max:100'],
            'wattage' => ['sometimes', 'numeric', 'min:0.5', 'max:100000'],
            'quantity' => ['sometimes', 'integer', 'min:1', 'max:1000'],
            'avg_hours_per_day' => ['sometimes', 'numeric', 'min:0', 'max:24'],
            'purchase_year' => ['nullable', 'integer', 'min:1950', 'max:' . now()->year],
            'star_rating' => ['nullable', 'integer', 'min:1', 'max:5'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
