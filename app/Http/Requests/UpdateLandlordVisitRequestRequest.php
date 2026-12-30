<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Models\VisitRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLandlordVisitRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $visitRequest = $this->route('visitRequest');

        return $user instanceof User
            && $user->role === 'landlord'
            && $visitRequest instanceof VisitRequest
            && $visitRequest->listing()->where('user_id', $user->getKey())->exists();
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(['confirmed', 'declined'])],
        ];
    }
}
