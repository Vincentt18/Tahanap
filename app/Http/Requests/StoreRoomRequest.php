<?php

namespace App\Http\Requests;

use App\Models\Room;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRoomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('listing')) ?? false;
    }

    /**
     * Only shared rooms count beds, and an opening date only applies to rooms that are not free yet.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'occupied_beds' => $this->input('room_type') === 'shared' ? ($this->input('occupied_beds') ?? 0) : 0,
            'available_from' => $this->boolean('is_available') ? null : $this->input('available_from'),
        ]);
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
            'available_from' => ['nullable', 'date', 'after:today'],
            'capacity' => ['required', 'integer', 'between:1,12'],
            'occupied_beds' => ['required', 'integer', 'min:0', 'lte:capacity'],
            'visitor_rule' => ['nullable', Rule::in(array_keys(Room::VISITOR_RULES))],
            'pets_allowed' => ['nullable', 'boolean'],
            'smoking_allowed' => ['nullable', 'boolean'],
            'minimum_stay_months' => ['nullable', 'integer', 'between:1,24'],
            'advance_months' => ['nullable', 'integer', 'between:1,12'],
        ];
    }
}
