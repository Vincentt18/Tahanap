<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreReviewReplyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('reply', $this->route('review')) ?? false;
    }

    /**
     * Each review on the page has its own form, so errors stay with the right one.
     */
    protected function prepareForValidation(): void
    {
        $this->errorBag = 'reviewReply'.$this->route('review')->getKey();
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['landlord_reply' => ['required', 'string', 'max:1000']];
    }
}
