<?php

namespace App\Http\Requests;

use App\Models\VisitRequest;
use Illuminate\Foundation\Http\FormRequest;

class StoreVisitAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        $visitRequest = $this->route('visitRequest');

        return $visitRequest instanceof VisitRequest
            && in_array($this->user()?->getKey(), [$visitRequest->user_id, $visitRequest->listing->user_id], true);
    }

    public function rules(): array
    {
        return ['attended' => ['required', 'boolean']];
    }
}
