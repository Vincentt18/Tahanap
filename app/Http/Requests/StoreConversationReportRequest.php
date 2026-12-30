<?php

namespace App\Http\Requests;

use App\Models\ConversationReport;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreConversationReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('participate', $this->route('inquiry')) ?? false;
    }

    public function rules(): array
    {
        return [
            'report_reason' => ['required', Rule::in(array_keys(ConversationReport::REASONS))],
            'report_details' => ['nullable', 'required_if:report_reason,other', 'string', 'max:1000'],
        ];
    }
}
