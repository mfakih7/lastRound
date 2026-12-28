<x-layouts.app
    title="Classes"
    :breadcrumbs="[
        ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
        ['label' => 'Classes'],
    ]"
>
    <x-listing.toolbar
        :action="route('admin.classes.index')"
        search-placeholder="Search class name"
    >
        <x-slot:filters>
            <x-form.select name="status" label="Status">
                <option value="">All statuses</option>
                <option value="active" @selected(request('status') === 'active')>Active</option>
                <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
            </x-form.select>

            <x-form.select name="branch_id" label="Branch">
                <option value="">All branches</option>
                @foreach ($branches as $branch)
                    <option value="{{ $branch->id }}" @selected((string) request('branch_id') === (string) $branch->id)>{{ $branch->name }}</option>
                @endforeach
            </x-form.select>

            <x-form.select name="coach_id" label="Coach">
                <option value="">All coaches</option>
                @foreach ($coaches as $coach)
                    <option value="{{ $coach->id }}" @selected((string) request('coach_id') === (string) $coach->id)>{{ $coach->trainerLabel() }}</option>
                @endforeach
            </x-form.select>
        </x-slot:filters>

        <x-slot:actions>
            <a href="{{ route('admin.classes.create') }}" class="btn btn-primary">
                <x-icon name="plus" class="h-4 w-4" />
                Add class
            </a>
        </x-slot:actions>
    </x-listing.toolbar>

    @if ($classes->isEmpty())
        <x-card>
            <x-empty-state
                icon="user-group"
                :title="request()->hasAny(['search', 'status', 'branch_id', 'coach_id']) ? 'No classes match the current search and filters.' : 'No group classes have been added yet.'"
                description="Create a recurring group class for a branch, then enroll clients."
            >
                @unless (request()->hasAny(['search', 'status', 'branch_id', 'coach_id']))
                    <a href="{{ route('admin.classes.create') }}" class="btn btn-primary">Add class</a>
                @endunless
            </x-empty-state>
        </x-card>
    @else
        <div class="hidden md:block">
            <x-listing.table>
                <thead>
                    <tr>
                        <th><x-listing.sort-link column="name" label="Class" /></th>
                        <th>Branch</th>
                        <th>Coach</th>
                        <th>Enrolled</th>
                        <th>Status</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($classes as $class)
                        <tr>
                            <td>
                                <a href="{{ route('admin.classes.show', $class) }}" class="font-semibold text-ink hover:text-brand">{{ $class->name }}</a>
                                <p class="mt-0.5 text-xs text-muted">{{ $class->scheduleLabel() }}</p>
                            </td>
                            <td>{{ $class->branch?->name ?? '—' }}</td>
                            <td>{{ $class->coach?->trainerLabel() ?? '—' }}</td>
                            <td>{{ $class->active_enrollments_count }}{{ $class->capacity ? ' / '.$class->capacity : '' }}</td>
                            <td><x-status-badge :status="$class->is_active ? 'active' : 'inactive'" /></td>
                            <td class="text-right">@include('admin.classes.partials.actions', ['class' => $class])</td>
                        </tr>
                    @endforeach
                </tbody>
            </x-listing.table>
            <x-listing.pagination :paginator="$classes" />
        </div>

        <div class="space-y-3 md:hidden">
            @foreach ($classes as $class)
                <div class="list-card">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <a href="{{ route('admin.classes.show', $class) }}" class="font-semibold text-ink hover:text-brand">{{ $class->name }}</a>
                            <p class="mt-1 text-sm text-muted">{{ $class->branch?->name }} · {{ $class->coach?->trainerLabel() }}</p>
                        </div>
                        <div class="flex shrink-0 items-center gap-2">
                            <x-status-badge :status="$class->is_active ? 'active' : 'inactive'" />
                            @include('admin.classes.partials.actions', ['class' => $class])
                        </div>
                    </div>
                    <p class="mt-3 text-sm text-muted">
                        {{ $class->scheduleLabel() }} · {{ $class->active_enrollments_count }}{{ $class->capacity ? ' / '.$class->capacity : '' }} enrolled
                    </p>
                </div>
            @endforeach
            <x-card :padding="false">
                <x-listing.pagination :paginator="$classes" />
            </x-card>
        </div>
    @endif
</x-layouts.app>
