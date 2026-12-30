<?php

namespace App\Http\Requests;

use App\Models\SavedSearch;
use Illuminate\Validation\Validator;

class StoreSavedSearchRequest extends ListingSearchRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'tenant';
    }

    public function rules(): array
    {
        return [
            ...parent::rules(),
            'name' => ['required', 'string', 'max:60'],
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->user()->savedSearches()->count() >= SavedSearch::MAX_PER_USER) {
                    $validator->errors()->add('name', __('You can save up to :max searches. Remove one before adding another.', [
                        'max' => SavedSearch::MAX_PER_USER,
                    ]));
                }
            },
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function filters(): array
    {
        return collect($this->validated())
            ->except(['name', 'sort'])
            ->reject(fn (mixed $value): bool => $value === null || $value === '' || $value === [])
            ->all();
    }
}
