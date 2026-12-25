<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SimulateBillRequest extends FormRequest
{
    public function authorize(): bool
    {
        $property = $this->route('property');

        return $this->user()?->isAdmin() || $property?->user_id === $this->user()?->id;
    }

    public function rules(): array
    {
        $propertyId = $this->route('property')?->id;

        return [
            'overrides' => ['sometimes', 'array'],
            'overrides.*' => ['numeric', 'min:0', 'max:24'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            $property = $this->route('property');
            $overrides = $this->input('overrides', []);

            if (! is_array($overrides) || $property === null) {
                return;
            }

            $validIds = $property->appliances()->pluck('id')->map(fn ($id) => (int) $id)->all();

            foreach (array_keys($overrides) as $applianceId) {
                if (! in_array((int) $applianceId, $validIds, true)) {
                    $validator->errors()->add('overrides', 'One or more appliances do not belong to this property.');
                    break;
                }
            }
        });
    }
}
