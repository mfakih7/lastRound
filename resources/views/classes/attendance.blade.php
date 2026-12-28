@php
    $isAdmin = auth()->user()->isAdmin();
    $class = $occurrence->groupClass;
    $backUrl = $isAdmin ? route('admin.classes.show', $class) : route('coach.schedule.index');
    $editable = $occurrence->canTakeAttendance();
    $options = \App\Enums\AttendanceStatus::cases();
@endphp

<x-layouts.app
    title="Attendance"
    :breadcrumbs="$isAdmin ? [
        ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
        ['label' => 'Classes', 'url' => route('admin.classes.index')],
        ['label' => $class->name, 'url' => $backUrl],
        ['label' => 'Attendance'],
    ] : []"
>
    <div class="mx-auto max-w-2xl">
        <x-card :padding="false">
            <div class="card-header">
                <div>
                    <h2 class="ui-section-title">{{ $class->name }}</h2>
                    <p class="mt-0.5 text-sm text-muted">
                        {{ \App\Support\DateFormat::longWeekdayDate($occurrence->session_date) }} · {{ $occurrence->timeRangeLabel() }}
                        @if ($class->branch) · {{ $class->branch->name }} @endif
                        · {{ $occurrence->coach?->trainerLabel() }}
                    </p>
                </div>
                <x-status-badge :status="$occurrence->status" />
            </div>

            <form method="POST" action="{{ route('class-sessions.attendance.update', $occurrence) }}" class="p-4 sm:p-5">
                @csrf
                @method('PUT')

                @unless ($editable)
                    <x-alert type="info" class="mb-4">
                        {{ $occurrence->isCancelled() ? 'This session was cancelled.' : 'Attendance can be taken on or after the session date.' }}
                    </x-alert>
                @endunless

                @if ($roster->isEmpty())
                    <x-empty-state icon="users" title="No clients enrolled." description="Enrolled clients appear here for attendance." />
                @else
                    <ul class="divide-y divide-line">
                        @foreach ($roster as $client)
                            @php
                                $current = $marked->get($client->id);
                                $current = $current instanceof \BackedEnum ? $current->value : $current;
                            @endphp
                            <li class="flex flex-col gap-2 py-3 sm:flex-row sm:items-center sm:justify-between">
                                <span class="font-medium">{{ $client->full_name }}</span>
                                <div class="flex flex-wrap gap-x-4 gap-y-2">
                                    @foreach ($options as $option)
                                        <label class="flex items-center gap-1.5 text-sm">
                                            <input type="radio" name="attendance[{{ $client->id }}]" value="{{ $option->value }}" @checked($current === $option->value) @disabled(! $editable)>
                                            {{ $option->label() }}
                                        </label>
                                    @endforeach
                                    <label class="flex items-center gap-1.5 text-sm text-muted">
                                        <input type="radio" name="attendance[{{ $client->id }}]" value="" @checked($current === null) @disabled(! $editable)>
                                        Unmarked
                                    </label>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif

                <div class="form-actions mt-4">
                    <a href="{{ $backUrl }}" class="btn btn-secondary">Back</a>
                    @if ($editable && $roster->isNotEmpty())
                        <button type="submit" class="btn btn-primary">Save attendance</button>
                    @endif
                </div>
            </form>
        </x-card>
    </div>
</x-layouts.app>
