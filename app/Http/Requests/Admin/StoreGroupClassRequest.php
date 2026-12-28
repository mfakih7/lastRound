<?php

namespace App\Http\Requests\Admin;

use App\Models\GroupClass;
use App\Models\User;
use App\Rules\SelectableBranch;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreGroupClassRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        // days[weekday][enabled|start_time|end_time] → schedules[weekday][start_time|end_time]
        $schedules = [];

        foreach ((array) $this->input('days', []) as $weekday => $day) {
            if (array_key_exists((int) $weekday, GroupClass::WEEKDAYS) && is_array($day) && ! empty($day['enabled'])) {
                $schedules[(int) $weekday] = [
                    'start_time' => substr((string) ($day['start_time'] ?? ''), 0, 5),
                    'end_time' => substr((string) ($day['end_time'] ?? ''), 0, 5),
                ];
            }
        }

        $this->merge([
            'name' => trim((string) $this->input('name')),
            'capacity' => $this->filled('capacity') ? $this->input('capacity') : null,
            'is_active' => $this->boolean('is_active'),
            'schedules' => $schedules,
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $class = $this->route('class');

        return [
            'name' => ['required', 'string', 'max:191'],
            'branch_id' => ['required', 'integer', new SelectableBranch([$class instanceof GroupClass ? $class->branch_id : null])],
            'coach_user_id' => ['required', 'integer', Rule::exists(User::class, 'id')],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:500'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on'],
            'description' => ['nullable', 'string', 'max:5000'],
            'is_active' => ['sometimes', 'boolean'],
            'schedules' => ['required', 'array', 'min:1'],
            'schedules.*.start_time' => ['required', 'date_format:H:i'],
            'schedules.*.end_time' => ['required', 'date_format:H:i'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            foreach ((array) $this->input('schedules') as $weekday => $slot) {
                if (($slot['end_time'] ?? '') !== '' && ($slot['end_time'] ?? '') <= ($slot['start_time'] ?? '')) {
                    $validator->errors()->add("schedules.{$weekday}.end_time", GroupClass::WEEKDAYS[$weekday].': end time must be after start time.');
                }
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Enter a class name.',
            'branch_id.required' => 'Select a branch.',
            'coach_user_id.required' => 'Select a coach.',
            'capacity.min' => 'Capacity must be at least 1, or leave it empty for no limit.',
            'starts_on.required' => 'Enter a start date.',
            'ends_on.after_or_equal' => 'End date cannot be before the start date.',
            'schedules.required' => 'Select at least one weekly training day.',
            'schedules.min' => 'Select at least one weekly training day.',
            'schedules.*.start_time.required' => 'Enter a start time for each selected day.',
            'schedules.*.end_time.required' => 'Enter an end time for each selected day.',
        ];
    }
}
