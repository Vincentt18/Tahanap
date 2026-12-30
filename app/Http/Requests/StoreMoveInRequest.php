<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreMoveInRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('listing')) ?? false;
    }

    public function rules(): array
    {
        return [
            'tenant_id' => ['required', 'integer'],
            'room_id' => ['required', 'integer', Rule::exists('rooms', 'id')->where('listing_id', $this->route('listing')->getKey())],
            'moved_in_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today', 'after:-1 year'],
            'updates_room' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Only someone who asked about this listing or requested a visit can be marked.
     *
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isEmpty() && $this->tenant() === null) {
                    $validator->errors()->add('tenant_id', __('Only someone who contacted you about this listing can be marked as moved in.'));
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['room_id' => __('room'), 'moved_in_on' => __('move-in date')];
    }

    public function tenant(): ?User
    {
        $listing = $this->route('listing');
        $tenantId = $this->integer('tenant_id');

        $hasContact = $listing->inquiries()->where('user_id', $tenantId)->exists()
            || $listing->visitRequests()->where('user_id', $tenantId)->exists();

        return $hasContact ? User::query()->find($tenantId) : null;
    }
}
