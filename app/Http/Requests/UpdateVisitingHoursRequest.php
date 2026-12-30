<?php

namespace App\Http\Requests;

use App\Services\VisitSchedule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

class UpdateVisitingHoursRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('listing')) ?? false;
    }

    public function rules(): array
    {
        return [
            'hours' => ['required', 'array:0,1,2,3,4,5,6'],
            'hours.*' => ['array:is_open,starts_at,ends_at'],
            'hours.*.is_open' => ['nullable', 'boolean'],
            'hours.*.starts_at' => ['nullable', 'required_with:hours.*.is_open', 'date_format:H:i'],
            'hours.*.ends_at' => ['nullable', 'required_with:hours.*.is_open', 'date_format:H:i'],
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                foreach ($this->openDays() as $day) {
                    $firstVisitEnds = Carbon::createFromFormat('H:i', $day['starts_at'])->addMinutes(VisitSchedule::SLOT_MINUTES);

                    if (! $firstVisitEnds->isSameDay(now()) || $firstVisitEnds->format('H:i') > $day['ends_at']) {
                        $validator->errors()->add("hours.{$day['weekday']}.ends_at", __('Closing time must be at least one hour after opening time.'));
                    }
                }
            },
        ];
    }

    /**
     * @return list<array{weekday: int, starts_at: string, ends_at: string}>
     */
    public function openDays(): array
    {
        return collect($this->input('hours', []))
            ->filter(fn (array $day): bool => (bool) ($day['is_open'] ?? false))
            ->map(fn (array $day, int|string $weekday): array => [
                'weekday' => (int) $weekday,
                'starts_at' => $day['starts_at'],
                'ends_at' => $day['ends_at'],
            ])
            ->values()
            ->all();
    }
}
