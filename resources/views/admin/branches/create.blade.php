<x-layouts.app
    title="Add branch"
    :breadcrumbs="[
        ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
        ['label' => 'Branches', 'url' => route('admin.branches.index')],
        ['label' => 'Add'],
    ]"
>
    <x-card>
        <form method="POST" action="{{ route('admin.branches.store') }}" class="space-y-6">
            @csrf
            @include('admin.branches._form')
            <div class="form-actions">
                <a href="{{ route('admin.branches.index') }}" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">Save branch</button>
            </div>
        </form>
    </x-card>
</x-layouts.app>
