<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreInquiryReplyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('participate', $this->route('inquiry')) ?? false;
    }

    public function rules(): array
    {
        return [
            'message' => ['required', 'string', 'max:2000'],
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $inquiry = $this->route('inquiry');

                if ($inquiry->tenant->isSuspended() || $inquiry->listing->landlord->isSuspended()) {
                    $validator->errors()->add('message', __('The other person’s account is suspended, so replies are turned off.'));
                } elseif ($inquiry->listing->landlord->role !== 'landlord') {
                    $validator->errors()->add('message', __('This person no longer rents out rooms here, so replies are turned off.'));
                }

                if ($inquiry->status === 'closed') {
                    $validator->errors()->add('message', __('This inquiry is closed, so new replies cannot be added.'));
                }
            },
        ];
    }
}
