<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserSearchRequest extends FormRequest
{
    /**
     * @var array<string, string>
     */
    public const array STATUSES = [
        'active' => 'Active',
        'suspended' => 'Suspended',
        'verified' => 'Verified landlords',
        'unverified' => 'Unverified landlords',
    ];

    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', Rule::in(['tenant', 'landlord', 'admin'])],
            'status' => ['nullable', Rule::in(array_keys(self::STATUSES))],
        ];
    }
}
