<?php

namespace App\Http\Requests;

use App\Models\Inquiry;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLandlordInquiryRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $inquiry = $this->route('inquiry');

        return $user instanceof User
            && $user->role === 'landlord'
            && $inquiry instanceof Inquiry
            && $inquiry->listing()->where('user_id', $user->getKey())->exists();
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(['new', 'contacted', 'closed'])],
        ];
    }
}
