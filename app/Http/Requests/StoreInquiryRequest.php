<?php

namespace App\Http\Requests;

use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreInquiryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'tenant';
    }

    public function rules(): array
    {
        $listingId = $this->route('listing')->getKey();

        return [
            'inquiry_room_id' => [
                'nullable',
                'integer',
                Rule::exists('rooms', 'id')
                    ->where('listing_id', $listingId)
                    ->where(fn (Builder $query) => $query
                        ->where(fn (Builder $roomQuery) => $roomQuery->where('is_available', true)->whereColumn('occupied_beds', '<', 'capacity'))
                        ->orWhereDate('available_from', '>', today())),
            ],
            'inquiry_message' => ['required', 'string', 'min:10', 'max:2000'],
            'inquiry_privacy_consent' => ['accepted'],
        ];
    }
}
