<?php

namespace App\Http\Requests;

use App\Models\LandlordVerification;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLandlordVerificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'landlord';
    }

    public function rules(): array
    {
        return [
            'document_type' => ['required', Rule::in(array_keys(LandlordVerification::DOCUMENT_TYPES))],
            'document' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'extensions:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'document_consent' => ['accepted'],
        ];
    }
}
