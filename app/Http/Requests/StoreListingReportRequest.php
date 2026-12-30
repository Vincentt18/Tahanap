<?php

namespace App\Http\Requests;

use App\Models\ListingReport;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreListingReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null
            && $this->user()->getKey() !== $this->route('listing')->user_id;
    }

    public function rules(): array
    {
        return [
            'report_reason' => ['required', Rule::in(array_keys(ListingReport::REASONS))],
            'report_details' => ['nullable', 'required_if:report_reason,other', 'string', 'max:1000'],
        ];
    }
}
