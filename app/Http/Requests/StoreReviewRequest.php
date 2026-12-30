<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasVisited($this->route('listing')) ?? false;
    }

    public function rules(): array
    {
        return [
            'review_rating' => ['required', 'integer', 'between:1,5'],
            'review_comment' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
