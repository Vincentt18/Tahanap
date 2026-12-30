<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListingSearchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'reference_point_id' => [
                'nullable',
                'required_with:walking_minutes',
                'required_if:sort,distance',
                Rule::exists('reference_points', 'id')->where('is_active', true),
            ],
            'walking_minutes' => ['nullable', Rule::in([5, 10, 15, 20])],
            'min_rent' => ['nullable', 'integer', 'between:500,200000'],
            'max_rent' => ['nullable', 'integer', 'between:500,200000', Rule::when($this->filled('min_rent'), 'gte:min_rent')],
            'utilities' => ['nullable', 'array', 'max:3'],
            'utilities.*' => ['required', 'string', 'distinct', Rule::in(['water', 'electricity', 'wi-fi'])],
            'room_type' => ['nullable', Rule::in(['private', 'shared', 'studio'])],
            'gender_policy' => ['nullable', Rule::in(['any', 'women_only', 'men_only'])],
            'curfew' => ['nullable', Rule::in(['none', '20:00', '21:00', '22:00', '23:00'])],
            'availability' => ['nullable', Rule::in(['available', 'soon', 'any'])],
            'sort' => ['nullable', Rule::in(['distance', 'rent', 'newest'])],
        ];
    }
}
