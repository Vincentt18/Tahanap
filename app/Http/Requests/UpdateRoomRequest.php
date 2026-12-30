<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRoomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('listing')) ?? false;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'room_type' => ['required', Rule::in(['private', 'shared', 'studio'])],
            'monthly_rent' => ['required', 'integer', 'between:500,200000'],
            'deposit' => ['required', 'integer', 'between:0,200000'],
            'monthly_utilities' => ['nullable', 'integer', 'between:0,50000'],
            'gender_policy' => ['required', Rule::in(['any', 'women_only', 'men_only'])],
            'curfew' => ['nullable', 'date_format:H:i'],
            'is_available' => ['required', 'boolean'],
            'available_from' => ['nullable', 'date'],
            'capacity' => ['required', 'integer', 'between:1,12'],
        ];
    }
}
