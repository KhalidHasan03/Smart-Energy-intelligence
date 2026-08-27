<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreApplianceRequest extends FormRequest
{
    public function authorize(): bool
    {
        $property = $this->route('property');

        return $this->user()->isAdmin() || $property?->user_id === $this->user()->id;
    }

    public function rules(): array
    {
        return [
            'appliance_category_id' => ['required', 'integer', 'exists:appliance_categories,id'],
            'room_id' => [
                'nullable',
                'integer',
                Rule::exists('rooms', 'id')->where('property_id', $this->route('property')?->id),
            ],
            'name' => ['required', 'string', 'max:255'],
            'brand' => ['nullable', 'string', 'max:100'],
            'model' => ['nullable', 'string', 'max:100'],
            'wattage' => ['required', 'numeric', 'min:0.5', 'max:100000'],
            'quantity' => ['required', 'integer', 'min:1', 'max:1000'],
            'avg_hours_per_day' => ['required', 'numeric', 'min:0', 'max:24'],
            'purchase_year' => ['nullable', 'integer', 'min:1950', 'max:' . now()->year],
            'star_rating' => ['nullable', 'integer', 'min:1', 'max:5'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('room_id') && ($this->input('room_id') === '' || $this->input('room_id') === null)) {
            $this->merge(['room_id' => null]);
        }
    }
}
