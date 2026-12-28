<x-layouts.app
    title="{{ $branch->name }}"
    :breadcrumbs="[
        ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
        ['label' => 'Branches', 'url' => route('admin.branches.index')],
        ['label' => $branch->name],
    ]"
>
    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-end">
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.branches.edit', $branch) }}" class="btn btn-secondary">Edit</a>
            @if ($branch->is_active)
                <form method="POST" action="{{ route('admin.branches.deactivate', $branch) }}" onsubmit="return confirm('Deactivate this branch? It will no longer be available for new assignments.')">
                    @csrf
                    <button type="submit" class="btn btn-secondary">Deactivate</button>
                </form>
            @else
                <form method="POST" action="{{ route('admin.branches.activate', $branch) }}">
                    @csrf
                    <button type="submit" class="btn btn-primary">Activate</button>
                </form>
            @endif
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <x-card class="lg:col-span-2">
            <div class="flex flex-wrap items-center gap-2">
                <h2 class="ui-section-title">Branch details</h2>
                <x-status-badge :status="$branch->is_active ? 'active' : 'inactive'" />
            </div>
            <dl class="mt-5 grid gap-4 sm:grid-cols-2">
                <x-meta label="Name">{{ $branch->name }}</x-meta>
                <x-meta label="Phone">{{ $branch->phone ?: '—' }}</x-meta>
                <x-meta label="Address">{{ $branch->address ?: '—' }}</x-meta>
                <x-meta label="Clients (preferred)">
                    <a href="{{ route('admin.clients.index', ['branch_id' => $branch->id]) }}" class="hover:text-brand">{{ $branch->clients_count }}</a>
                </x-meta>
                <x-meta label="Private sessions">
                    <a href="{{ route('admin.schedule.index', ['view' => 'week', 'branch_id' => $branch->id]) }}" class="hover:text-brand">{{ $branch->training_sessions_count }}</a>
                </x-meta>
            </dl>
            @if (! $branch->canBeDeleted())
                <x-alert type="info" class="mt-6">
                    Clients, coaches, or sessions are linked to this branch, so it cannot be deleted. Deactivate it if it should no longer be assigned.
                </x-alert>
            @endif
        </x-card>

        <x-card>
            <h2 class="ui-section-title">Coaches ({{ $branch->coaches_count }})</h2>
            @if ($branch->coaches->isEmpty())
                <p class="mt-3 text-sm text-muted">No coaches assigned. Assign branches from a coach’s edit page.</p>
            @else
                <ul class="mt-3 space-y-2">
                    @foreach ($branch->coaches as $coach)
                        <li>
                            <a href="{{ route('admin.coaches.show', $coach) }}" class="text-sm font-medium hover:text-brand">{{ $coach->trainerLabel() }}</a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-card>
    </div>
</x-layouts.app>
