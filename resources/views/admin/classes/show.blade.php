@php
    $activeCount = $class->active_enrollments_count;
    $isFull = $class->capacity !== null && $activeCount >= $class->capacity;
    $canEnroll = $class->is_active && ! $isFull;
@endphp

<x-layouts.app
    title="{{ $class->name }}"
    :breadcrumbs="[
        ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
        ['label' => 'Classes', 'url' => route('admin.classes.index')],
        ['label' => $class->name],
    ]"
>
    <div class="space-y-6">
        {{-- Class details --}}
        <x-card :padding="false">
            <div class="card-header">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="ui-section-title">Class details</h2>
                    <x-status-badge :status="$class->is_active ? 'active' : 'inactive'" />
                </div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('admin.classes.edit', $class) }}" class="btn btn-secondary">
                        <x-icon name="pencil" class="h-4 w-4" />
                        Edit
                    </a>
                    <x-menu label="Class actions">
                        @if ($class->is_active)
                            <form method="POST" action="{{ route('admin.classes.generate', $class) }}">
                                @csrf
                                <button type="submit" class="menu-item">
                                    <x-icon name="calendar" class="h-4 w-4" />
                                    Generate upcoming sessions
                                </button>
                            </form>
                            <form method="POST" action="{{ route('admin.classes.deactivate', $class) }}" onsubmit="return confirm(@js($class->deactivationWarning()))">
                                @csrf
                                <button type="submit" class="menu-item">
                                    <x-icon name="ban" class="h-4 w-4" />
                                    Deactivate
                                </button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('admin.classes.activate', $class) }}">
                                @csrf
                                <button type="submit" class="menu-item">
                                    <x-icon name="check" class="h-4 w-4" />
                                    Activate
                                </button>
                            </form>
                        @endif
                    </x-menu>
                </div>
            </div>
            <div class="p-5 sm:p-6">
                <dl class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <x-meta label="Branch">{{ $class->branch?->name ?? '—' }}</x-meta>
                    <x-meta label="Coach">{{ $class->coach?->trainerLabel() ?? '—' }}</x-meta>
                    <x-meta label="Capacity">{{ $class->capacity ? $activeCount.' / '.$class->capacity : $activeCount.' enrolled · no limit' }}</x-meta>
                    <x-meta label="Dates">{{ format_date($class->starts_on) }} – {{ $class->ends_on ? format_date($class->ends_on) : 'Ongoing' }}</x-meta>
                    <div class="sm:col-span-2 lg:col-span-4">
                        <x-meta label="Weekly schedule">{{ $class->scheduleLabel() }}</x-meta>
                    </div>
                    @if ($class->description)
                        <div class="sm:col-span-2 lg:col-span-4">
                            <dt class="ui-label">Description</dt>
                            <dd class="ui-value whitespace-pre-wrap font-normal">{{ $class->description }}</dd>
                        </div>
                    @endif
                </dl>
                @unless ($class->is_active)
                    <x-alert type="info" class="mt-5">This class is inactive. No new sessions are generated and no new clients can be enrolled.</x-alert>
                @endunless
            </div>
        </x-card>

        {{-- Enrolled clients --}}
        <x-card :padding="false">
            <div class="card-header">
                <div>
                    <h2 class="ui-section-title">Enrolled clients</h2>
                    <p class="text-sm text-muted">{{ $activeCount }} active{{ $isFull ? ' · class is full' : '' }}</p>
                </div>
                @if ($canEnroll)
                    <button type="button" class="btn btn-primary" data-reveal="enroll-form">
                        <x-icon name="plus" class="h-4 w-4" />
                        Enroll client
                    </button>
                @endif
            </div>

            @if ($canEnroll)
                <div id="enroll-form" @class(['border-b border-line bg-zinc-50 px-5 py-4 sm:px-6', 'hidden' => ! $errors->has('client_id')])>
                    <form method="POST" action="{{ route('admin.classes.enrollments.store', $class) }}" class="flex flex-col gap-2 sm:flex-row sm:items-start">
                        @csrf
                        <div class="min-w-0 flex-1">
                            <x-form.select name="client_id" aria-label="Client to enroll">
                                <option value="">Select client</option>
                                @foreach ($enrollableClients as $option)
                                    <option value="{{ $option->id }}" @selected((string) old('client_id') === (string) $option->id)>{{ $option->full_name }}</option>
                                @endforeach
                            </x-form.select>
                        </div>
                        <button type="submit" class="btn btn-primary">Enroll</button>
                        <button type="button" class="btn btn-secondary" data-reveal="enroll-form">Cancel</button>
                    </form>
                </div>
            @endif

            @if ($enrollments->isEmpty())
                <div class="p-5">
                    <x-empty-state icon="users" title="No clients enrolled yet." description="Enrolled clients appear here and on each session's attendance list." />
                </div>
            @else
                <ul class="divide-y divide-line">
                    @foreach ($enrollments as $enrollment)
                        <li class="flex items-center justify-between gap-3 px-5 py-3 sm:px-6">
                            <div class="min-w-0">
                                <a href="{{ route('admin.clients.show', $enrollment->client_id) }}" class="block truncate font-medium hover:text-brand">{{ $enrollment->client?->full_name }}</a>
                                <p class="truncate text-xs text-muted">
                                    {{ $enrollment->client?->phone ? $enrollment->client->phone.' · ' : '' }}{{ $enrollment->isActive() ? 'Since '.format_date($enrollment->enrolled_on) : 'Withdrawn '.format_date($enrollment->withdrawn_on) }}
                                </p>
                            </div>
                            <div class="flex shrink-0 items-center gap-2">
                                @unless ($enrollment->isActive())
                                    <x-status-badge :status="$enrollment->status" />
                                @endunless
                                <x-menu label="Enrollment actions">
                                    <x-menu.item :href="route('admin.clients.show', $enrollment->client_id)">
                                        <x-icon name="eye" class="h-4 w-4" />
                                        View client
                                    </x-menu.item>
                                    @if ($enrollment->isActive())
                                        <form method="POST" action="{{ route('admin.classes.enrollments.withdraw', [$class, $enrollment]) }}" onsubmit="return confirm('Withdraw this client from the class?')">
                                            @csrf
                                            <button type="submit" class="menu-item menu-item-danger">
                                                <x-icon name="ban" class="h-4 w-4" />
                                                Withdraw
                                            </button>
                                        </form>
                                    @endif
                                </x-menu>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-card>

        {{-- Class sessions --}}
        <x-card :padding="false">
            <div class="card-header">
                <div>
                    <h2 class="ui-section-title">Class sessions</h2>
                    <p class="text-sm text-muted">Last 2 weeks and upcoming · {{ $class->upcoming_sessions_count }} upcoming</p>
                </div>
            </div>

            @if ($sessions->isEmpty())
                <div class="p-5">
                    <x-empty-state icon="calendar" title="No class sessions yet." description="Sessions are generated from the weekly schedule while the class is active." />
                </div>
            @else
                <ul class="divide-y divide-line">
                    @foreach ($sessions as $occurrence)
                        @php
                            $editable = $occurrence->session_date->gte(today());
                            $substitute = (int) $occurrence->coach_user_id !== (int) $class->coach_user_id;
                        @endphp
                        <li class="px-5 py-3 sm:px-6">
                            <div class="flex items-center justify-between gap-3">
                                <div @class(['min-w-0', 'opacity-60' => $occurrence->isCancelled()])>
                                    <p class="font-medium">
                                        {{ \App\Support\DateFormat::weekdayDate($occurrence->session_date) }} · {{ $occurrence->timeRangeLabel() }}
                                    </p>
                                    <p class="truncate text-xs text-muted">
                                        {{ $occurrence->coach?->trainerLabel() }}{{ $substitute ? ' (substitute)' : '' }}
                                        @if ($occurrence->attendances_count)
                                            · {{ $occurrence->attendances_count }} marked
                                        @endif
                                    </p>
                                </div>
                                <div class="flex shrink-0 items-center gap-2">
                                    <x-status-badge :status="$occurrence->status" />
                                    @if ($occurrence->canTakeAttendance() || $editable)
                                        <x-menu label="Session actions">
                                            @if ($occurrence->canTakeAttendance())
                                                <x-menu.item :href="route('class-sessions.attendance.edit', $occurrence)">
                                                    <x-icon name="check" class="h-4 w-4" />
                                                    Attendance
                                                </x-menu.item>
                                            @endif
                                            @if ($editable && ! $occurrence->isCancelled())
                                                <button type="button" class="menu-item" data-reveal="coach-form-{{ $occurrence->id }}">
                                                    <x-icon name="user" class="h-4 w-4" />
                                                    Change coach
                                                </button>
                                                <form method="POST" action="{{ route('admin.class-sessions.cancel', $occurrence) }}" onsubmit="return confirm('Cancel this class session?')">
                                                    @csrf
                                                    <button type="submit" class="menu-item menu-item-danger">
                                                        <x-icon name="ban" class="h-4 w-4" />
                                                        Cancel session
                                                    </button>
                                                </form>
                                            @elseif ($editable)
                                                <form method="POST" action="{{ route('admin.class-sessions.restore', $occurrence) }}">
                                                    @csrf
                                                    <button type="submit" class="menu-item">
                                                        <x-icon name="check" class="h-4 w-4" />
                                                        Restore session
                                                    </button>
                                                </form>
                                            @endif
                                        </x-menu>
                                    @endif
                                </div>
                            </div>

                            @if ($editable && ! $occurrence->isCancelled())
                                <div id="coach-form-{{ $occurrence->id }}" class="mt-3 hidden rounded-[12px] border border-line bg-zinc-50 p-3">
                                    <form method="POST" action="{{ route('admin.class-sessions.coach', $occurrence) }}" class="flex flex-col gap-2 sm:flex-row sm:items-center">
                                        @csrf
                                        @method('PUT')
                                        <select name="coach_user_id" class="form-select sm:max-w-xs" aria-label="Coach for this session">
                                            @foreach ($coaches->concat([$occurrence->coach])->filter()->unique('id') as $coachOption)
                                                <option value="{{ $coachOption->id }}" @selected((int) $coachOption->id === (int) $occurrence->coach_user_id)>{{ $coachOption->name }}</option>
                                            @endforeach
                                        </select>
                                        <button type="submit" class="btn btn-primary">Save coach</button>
                                        <button type="button" class="btn btn-secondary" data-reveal="coach-form-{{ $occurrence->id }}">Cancel</button>
                                    </form>
                                </div>
                            @endif
                        </li>
                    @endforeach
                </ul>
                <x-listing.pagination :paginator="$sessions" />
            @endif
        </x-card>
    </div>

    @push('scripts')
    <script>
        // Show/hide inline forms (enroll client, change coach) on demand.
        document.querySelectorAll('[data-reveal]').forEach((button) => {
            button.addEventListener('click', () => {
                const target = document.getElementById(button.dataset.reveal);
                if (!target) {
                    return;
                }

                const show = target.classList.contains('hidden');
                target.classList.toggle('hidden', !show);
                document.body.click(); // closes an open action menu

                if (show) {
                    target.querySelector('select')?.focus();
                }
            });
        });
    </script>
    @endpush
</x-layouts.app>
