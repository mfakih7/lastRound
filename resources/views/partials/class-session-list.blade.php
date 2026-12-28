{{-- Group class occurrences. Expects $classSessions; optional $showDate, $adminLinks. --}}
@php
    $showDate = $showDate ?? false;
    $adminLinks = $adminLinks ?? false;
@endphp

<ul class="space-y-3">
    @foreach ($classSessions as $occurrence)
        <li @class([
            'session-card',
            'session-card-cancelled' => $occurrence->isCancelled(),
        ])>
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="min-w-0">
                    <p class="ui-label">
                        Group class
                        @if ($showDate)
                            · {{ \App\Support\DateFormat::weekdayDate($occurrence->session_date) }}
                        @endif
                    </p>
                    <p class="mt-1 font-semibold">
                        @if ($adminLinks)
                            <a href="{{ route('admin.classes.show', $occurrence->group_class_id) }}" class="hover:text-brand">{{ $occurrence->groupClass?->name }}</a>
                        @else
                            {{ $occurrence->groupClass?->name }}
                        @endif
                    </p>
                    <p class="mt-0.5 text-sm text-muted">
                        {{ $occurrence->timeRangeLabel() }}
                        @if ($occurrence->groupClass?->branch)
                            · {{ $occurrence->groupClass->branch->name }}
                        @endif
                        @if ($adminLinks)
                            · {{ $occurrence->coach?->trainerLabel() }}
                        @endif
                        @if ($occurrence->isSubstitute())
                            · Substitute coach
                        @endif
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <x-status-badge :status="$occurrence->status" />
                    @if ($occurrence->canTakeAttendance())
                        @can('manageAttendance', $occurrence)
                            <a href="{{ route('class-sessions.attendance.edit', $occurrence) }}" class="btn btn-secondary px-3 py-1.5 text-xs">Attendance</a>
                        @endcan
                    @endif
                </div>
            </div>
        </li>
    @endforeach
</ul>
