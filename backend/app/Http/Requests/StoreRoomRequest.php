<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreRoomRequest extends FormRequest
{
    public function authorize(): bool
    {
        $property = $this->route('property');

        return $this->user()->isAdmin() || $property?->user_id === $this->user()->id;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'room_type' => ['nullable', 'string', 'max:50'],
            'floor' => ['nullable', 'integer', 'min:-10', 'max:200'],
        ];
    }
}
