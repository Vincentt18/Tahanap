<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

class RescheduleVisitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'tenant';
    }

    public function rules(): array
    {
        return [
            'requested_at' => ['required', 'date', 'after:now'],
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isEmpty()
                    && Carbon::parse($this->input('requested_at'))->equalTo($this->route('visitRequest')->requested_at)) {
                    $validator->errors()->add('requested_at', __('Choose a different time from the current one.'));
                }
            },
        ];
    }
}
