@php
    $class ??= null;
    $slots = $class?->schedules?->keyBy('weekday') ?? collect();
    $selectedBranchId = (string) old('branch_id', $class?->branch_id);
    $selectedCoachId = (string) old('coach_user_id', $class?->coach_user_id);
@endphp

<div class="space-y-8">
    <x-form.section title="Class details" description="Each class belongs to one branch and is led by a coach assigned to that branch.">
        <div class="grid gap-4 sm:grid-cols-2">
            <x-form.input name="name" label="Name" :value="$class?->name" required />

            <x-form.select name="branch_id" label="Branch" required>
                <option value="">Select branch</option>
                @foreach ($branches as $branch)
                    <option value="{{ $branch->id }}" @selected($selectedBranchId === (string) $branch->id)>
                        {{ $branch->name }}{{ $branch->is_active ? '' : ' (inactive)' }}
                    </option>
                @endforeach
            </x-form.select>

            <div>
                <x-form.select name="coach_user_id" label="Coach" required>
                    <option value="">Select coach</option>
                    @foreach ($coaches as $coach)
                        <option value="{{ $coach->id }}" data-branch-ids="{{ $coach->branches->pluck('id')->join(',') }}" @selected($selectedCoachId === (string) $coach->id)>
                            {{ $coach->trainerLabel() }}
                        </option>
                    @endforeach
                </x-form.select>
                <p class="form-help">Only coaches assigned to the selected branch can be chosen.</p>
            </div>

            <div>
                <x-form.input name="capacity" type="number" min="1" max="500" label="Maximum capacity" :value="$class?->capacity" />
                <p class="form-help">Leave empty for no limit.</p>
            </div>

            <x-form.input name="starts_on" type="date" label="Start date" :value="old('starts_on', $class?->starts_on?->format('Y-m-d') ?? today()->toDateString())" required />
            <x-form.input name="ends_on" type="date" label="End date" :value="old('ends_on', $class?->ends_on?->format('Y-m-d'))" />

            <div class="flex items-end pb-1">
                <x-form.checkbox name="is_active" label="Active" :checked="old('is_active', $class?->is_active ?? true)" />
            </div>

            <div class="sm:col-span-2">
                <x-form.textarea name="description" label="Description" :value="$class?->description" rows="3" />
            </div>
        </div>
    </x-form.section>

    <x-form.section title="Weekly schedule" description="Select the training days and times. Sessions are generated {{ \App\Services\GroupClassService::WEEKS_AHEAD }} weeks ahead.">
        <div class="space-y-2">
            <div class="hidden grid-cols-[10rem_12rem_12rem] gap-3 px-3 sm:grid" aria-hidden="true">
                <span class="form-label mb-0">Day</span>
                <span class="form-label mb-0">Start time</span>
                <span class="form-label mb-0">End time</span>
            </div>
            @foreach (\App\Models\GroupClass::WEEKDAYS as $weekday => $dayName)
                @php
                    $slot = $slots->get($weekday);
                    $enabled = (bool) old("days.{$weekday}.enabled", $slot !== null);
                    $startValue = old("days.{$weekday}.start_time", $slot ? format_time($slot->start_time) : '');
                    $endValue = old("days.{$weekday}.end_time", $slot ? format_time($slot->end_time) : '');
                @endphp
                <div class="grid grid-cols-2 items-start gap-x-3 gap-y-2 rounded-[12px] border border-line px-3 py-2.5 sm:grid-cols-[10rem_12rem_12rem] sm:items-center" data-schedule-day>
                    <label class="col-span-2 flex min-h-11 items-center gap-2 text-sm font-medium text-zinc-800 sm:col-span-1">
                        <input type="checkbox" name="days[{{ $weekday }}][enabled]" value="1" class="form-checkbox" @checked($enabled) data-schedule-toggle>
                        {{ $dayName }}
                    </label>
                    <div>
                        <span class="form-label sm:hidden">Start time</span>
                        <x-form.time
                            name="days[{{ $weekday }}][start_time]"
                            id="days_{{ $weekday }}_start_time"
                            error-key="schedules.{{ $weekday }}.start_time"
                            aria-label="{{ $dayName }} start time"
                            :value="$startValue"
                            :disabled="! $enabled"
                        />
                    </div>
                    <div>
                        <span class="form-label sm:hidden">End time</span>
                        <x-form.time
                            name="days[{{ $weekday }}][end_time]"
                            id="days_{{ $weekday }}_end_time"
                            error-key="schedules.{{ $weekday }}.end_time"
                            aria-label="{{ $dayName }} end time"
                            :value="$endValue"
                            :disabled="! $enabled"
                        />
                    </div>
                </div>
            @endforeach
        </div>
        <x-form.error name="schedules" />
    </x-form.section>
</div>

@push('scripts')
<script>
    // Limit the coach list to coaches assigned to the selected branch.
    (() => {
        const branch = document.getElementById('branch_id');
        const coach = document.getElementById('coach_user_id');
        const initialBranch = branch?.value;
        const initialCoach = coach?.value;

        const filterCoaches = () => {
            [...coach.options].forEach((option) => {
                if (!option.value) {
                    return;
                }

                // The saved coach stays selectable for the saved branch, matching the server rule.
                const allowed = (branch.value !== '' && option.dataset.branchIds.split(',').includes(branch.value))
                    || (option.value === initialCoach && branch.value === initialBranch);
                option.hidden = !allowed;
                option.disabled = !allowed;
            });

            if (coach.selectedOptions[0]?.disabled) {
                coach.value = '';
            }
        };

        branch?.addEventListener('change', filterCoaches);
        filterCoaches();
    })();

    // Time fields are only editable for selected training days.
    document.querySelectorAll('[data-schedule-day]').forEach((row) => {
        const toggle = row.querySelector('[data-schedule-toggle]');
        const sync = () => {
            row.querySelectorAll('[data-time-select], [data-time-custom]').forEach((field) => {
                field.disabled = !toggle.checked;
            });
            row.classList.toggle('bg-zinc-50', !toggle.checked);
        };

        toggle.addEventListener('change', sync);
        sync();
    });
</script>
@endpush
