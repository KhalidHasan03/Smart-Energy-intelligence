<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BillSplitRequest extends FormRequest
{
    public function authorize(): bool
    {
        $property = $this->route('property');

        return $this->user()?->isAdmin() || $property?->user_id === $this->user()?->id;
    }

    public function rules(): array
    {
        $property = $this->route('property');
        $roomIds = $property ? $property->rooms()->pluck('id')->map(fn ($id) => (int) $id)->all() : [];

        return [
            'period' => ['sometimes', Rule::in(['current_month', 'projected'])],
            'mode' => ['sometimes', Rule::in(['by_usage', 'equal_people'])],
            'people_count' => ['sometimes', 'integer', 'min:1', 'max:500'],
            'room_people' => ['sometimes', 'array'],
            'room_people.*' => ['integer', 'min:1', 'max:100'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            $property = $this->route('property');
            $roomPeople = $this->input('room_people', []);
            if (! $property || ! is_array($roomPeople)) {
                return;
            }
            $validIds = $property->rooms()->pluck('id')->map(fn ($id) => (int) $id)->all();
            foreach (array_keys($roomPeople) as $roomId) {
                if (! in_array((int) $roomId, $validIds, true)) {
                    $validator->errors()->add('room_people', 'One or more rooms do not belong to this property.');
                    break;
                }
            }
        });
    }
}
