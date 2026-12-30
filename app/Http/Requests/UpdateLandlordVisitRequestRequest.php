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
            'visit_time' => ['nullable', 'date_format:Y-m-d H:i'],
        ];
    }

    /**
     * True when the tenant moved the visit after the landlord opened the page.
     */
    public function hasOldVisitTime(): bool
    {
        $visitTime = $this->validated('visit_time');

        return $visitTime !== null
            && $visitTime !== $this->route('visitRequest')->requested_at->format('Y-m-d H:i');
    }
}
