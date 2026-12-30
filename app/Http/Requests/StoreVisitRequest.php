<?php

namespace App\Http\Requests;

use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreVisitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'tenant';
    }

    public function rules(): array
    {
        $listingId = $this->route('listing')->getKey();

        return [
            'visit_room_id' => [
                'nullable',
                'integer',
                Rule::exists('rooms', 'id')
                    ->where('listing_id', $listingId)
                    ->where('is_available', true)
                    ->where(fn (Builder $query) => $query->whereColumn('occupied_beds', '<', 'capacity')),
            ],
            'requested_at' => ['required', 'date', 'after:now'],
            'visit_message' => ['nullable', 'string', 'max:2000'],
            'visit_privacy_consent' => ['accepted'],
        ];
    }
}
