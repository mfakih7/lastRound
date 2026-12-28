<x-layouts.app
    title="Branches"
    :breadcrumbs="[
        ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
        ['label' => 'Branches'],
    ]"
>
    <x-listing.toolbar
        :action="route('admin.branches.index')"
        search-placeholder="Search branch name, address, or phone"
    >
        <x-slot:filters>
            <x-form.select name="status" label="Status">
                <option value="">All statuses</option>
                <option value="active" @selected(request('status') === 'active')>Active</option>
                <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
            </x-form.select>
        </x-slot:filters>

        <x-slot:actions>
            <a href="{{ route('admin.branches.create') }}" class="btn btn-primary">
                <x-icon name="plus" class="h-4 w-4" />
                Add branch
            </a>
        </x-slot:actions>
    </x-listing.toolbar>

    @if ($branches->isEmpty())
        <x-card>
            <x-empty-state
                icon="map-pin"
                :title="request()->hasAny(['search', 'status']) ? 'No branches match the current search and filters.' : 'No branches have been added yet.'"
                description="Add your academy locations to assign coaches, clients, and sessions to them."
            >
                @unless (request()->hasAny(['search', 'status']))
                    <a href="{{ route('admin.branches.create') }}" class="btn btn-primary">Add branch</a>
                @endunless
            </x-empty-state>
        </x-card>
    @else
        <div class="hidden md:block">
            <x-listing.table>
                <thead>
                    <tr>
                        <th><x-listing.sort-link column="name" label="Name" /></th>
                        <th>Phone</th>
                        <th>Status</th>
                        <th><x-listing.sort-link column="coaches_count" label="Coaches" /></th>
                        <th><x-listing.sort-link column="clients_count" label="Clients" /></th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($branches as $branch)
                        <tr>
                            <td>
                                <a href="{{ route('admin.branches.show', $branch) }}" class="font-semibold text-ink hover:text-brand">
                                    {{ $branch->name }}
                                </a>
                                @if ($branch->address)
                                    <p class="mt-0.5 text-xs text-muted">{{ $branch->address }}</p>
                                @endif
                            </td>
                            <td>{{ $branch->phone ?: '—' }}</td>
                            <td><x-status-badge :status="$branch->is_active ? 'active' : 'inactive'" /></td>
                            <td>{{ $branch->coaches_count }}</td>
                            <td>{{ $branch->clients_count }}</td>
                            <td class="text-right">
                                @include('admin.branches.partials.actions', ['branch' => $branch])
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-listing.table>
            <x-listing.pagination :paginator="$branches" />
        </div>

        <div class="space-y-3 md:hidden">
            @foreach ($branches as $branch)
                <div class="list-card">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <a href="{{ route('admin.branches.show', $branch) }}" class="font-semibold text-ink hover:text-brand">
                                {{ $branch->name }}
                            </a>
                            <p class="mt-1 text-sm text-muted">{{ $branch->address ?: 'No address' }}</p>
                        </div>
                        <div class="flex shrink-0 items-center gap-2">
                            <x-status-badge :status="$branch->is_active ? 'active' : 'inactive'" />
                            @include('admin.branches.partials.actions', ['branch' => $branch])
                        </div>
                    </div>
                    <p class="mt-3 text-sm text-muted">{{ $branch->coaches_count }} coaches · {{ $branch->clients_count }} clients</p>
                </div>
            @endforeach
            <x-card :padding="false">
                <x-listing.pagination :paginator="$branches" />
            </x-card>
        </div>
    @endif
</x-layouts.app>
