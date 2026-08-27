<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTariffRequest extends FormRequest
{
    public function authorize(): bool
    {
        $property = $this->route('property');

        return $this->user()->isAdmin() || $property?->user_id === $this->user()->id;
    }

    public function rules(): array
    {
        return [
            'rate_per_kwh' => ['required', 'numeric', 'min:0.0001', 'max:10000'],
            'service_charge' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'currency' => ['nullable', 'string', 'size:3'],
            'effective_from' => [
                'required',
                'date',
                function (string $attribute, mixed $value, \Closure $fail) {
                    $exists = \App\Models\Tariff::query()
                        ->where('property_id', $this->route('property')?->id)
                        ->whereDate('effective_from', $value)
                        ->exists();

                    if ($exists) {
                        $fail('A tariff already exists for this effective date. Edit it instead.');
                    }
                },
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'effective_from.unique' => 'A tariff already exists for this effective date. Edit it instead.',
        ];
    }
}
