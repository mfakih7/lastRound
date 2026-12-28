{{--
    Time picker: a select with 15-minute steps (AM/PM labels) plus a "Custom time" option
    that reveals a native time input. Submits the same HH:MM value as <input type="time">.
    Pass the resolved value (including old()) via :value; use error-key for array-style names.
--}}
@props([
    'name',
    'label' => null,
    'value' => null,
    'errorKey' => null,
    'step' => 15,
])

@php
    $id = $attributes->get('id', $name);
    $errorKey ??= $name;
    $current = $value !== null && $value !== '' ? substr((string) $value, 0, 5) : '';
    $format = fn (string $time) => \Carbon\Carbon::createFromFormat('H:i', $time)->format('g:i A');

    $options = [];
    for ($minutes = 0; $minutes < 24 * 60; $minutes += $step) {
        $options[] = sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
    }

    // Keep an existing off-grid time (e.g. 18:10) selectable.
    if ($current !== '' && ! in_array($current, $options, true) && preg_match('/^\d{2}:\d{2}$/', $current)) {
        $options[] = $current;
        sort($options);
    }
@endphp

<div data-time-picker>
    @if ($label)
        <x-form.label :for="$id" :required="$attributes->has('required')">{{ $label }}</x-form.label>
    @endif
    <select
        name="{{ $name }}"
        id="{{ $id }}"
        @class(['form-select', 'form-input-error' => $errors->has($errorKey)])
        data-time-select
        {{ $attributes->except('id') }}
    >
        <option value="">Select time</option>
        @foreach ($options as $option)
            <option value="{{ $option }}" @selected($option === $current)>{{ $format($option) }}</option>
        @endforeach
        <option value="__custom">Custom time…</option>
    </select>
    <input
        type="time"
        class="form-input mt-2 hidden"
        aria-label="{{ $label ?? $attributes->get('aria-label', 'Time') }} (custom)"
        data-time-custom
    >
    <x-form.error :name="$errorKey" />
</div>
