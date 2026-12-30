<?php

namespace App\Http\Requests;

use App\Models\PlaceSuggestion;
use App\Models\ReferencePoint;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StorePlaceSuggestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'place_name' => ['required', 'string', 'min:3', 'max:255'],
            'place_type' => ['required', Rule::in(['college', 'factory'])],
            'place_address' => ['required', 'string', 'min:5', 'max:255'],
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $name = Str::lower($this->input('place_name'));
                $openSuggestions = PlaceSuggestion::query()->where('status', 'open');

                if (ReferencePoint::query()->where('is_active', true)->whereRaw('LOWER(name) = ?', [$name])->exists()) {
                    $validator->errors()->add('place_name', __('This place is already in the search. Look for it under “Reference place”.'));
                } elseif ((clone $openSuggestions)->whereRaw('LOWER(name) = ?', [$name])->exists()) {
                    $validator->errors()->add('place_name', __('Someone already suggested this place. An admin will check it soon.'));
                } elseif ($openSuggestions->whereBelongsTo($this->user(), 'suggestedBy')->count() >= PlaceSuggestion::MAX_OPEN_PER_USER) {
                    $validator->errors()->add('place_name', __('You have :max suggestions waiting. Please wait until an admin checks them.', ['max' => PlaceSuggestion::MAX_OPEN_PER_USER]));
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['place_name' => __('place name'), 'place_type' => __('place type'), 'place_address' => __('address')];
    }
}
