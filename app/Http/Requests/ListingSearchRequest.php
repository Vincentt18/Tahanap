<?php

namespace App\Http\Requests;

use App\Services\ListingSearch;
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
        $amenitySlugs = array_keys([...ListingSearch::UTILITIES, ...ListingSearch::AMENITIES]);

        return [
            'q' => ['nullable', 'string', 'max:100'],
            'reference_point_id' => [
                'nullable',
                'required_with:walking_minutes',
                'required_if:sort,distance',
                Rule::exists('reference_points', 'id')->where('is_active', true),
            ],
            'walking_minutes' => ['nullable', Rule::in(array_keys(ListingSearch::WALKING_TIMES))],
            'min_rent' => ['nullable', 'integer', 'between:500,200000'],
            'max_rent' => ['nullable', 'integer', 'between:500,200000', Rule::when($this->filled('min_rent'), 'gte:min_rent')],
            'utilities' => ['nullable', 'array', 'max:'.count($amenitySlugs)],
            'utilities.*' => ['required', 'string', 'distinct', Rule::in($amenitySlugs)],
            'room_type' => ['nullable', Rule::in(['private', 'shared', 'studio'])],
            'gender_policy' => ['nullable', Rule::in(['any', 'women_only', 'men_only'])],
            'curfew' => ['nullable', Rule::in(['none', '20:00', '21:00', '22:00', '23:00'])],
            'visitors_allowed' => ['nullable', Rule::in(['1'])],
            'pets_allowed' => ['nullable', Rule::in(['1'])],
            'minimum_stay' => ['nullable', Rule::in(ListingSearch::MINIMUM_STAYS)],
            'availability' => ['nullable', Rule::in(['available', 'soon', 'any'])],
            'sort' => ['nullable', Rule::in(['distance', 'rent', 'newest'])],
        ];
    }
}
