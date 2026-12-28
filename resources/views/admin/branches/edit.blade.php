<x-layouts.app
    title="Edit {{ $branch->name }}"
    :breadcrumbs="[
        ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
        ['label' => 'Branches', 'url' => route('admin.branches.index')],
        ['label' => $branch->name, 'url' => route('admin.branches.show', $branch)],
        ['label' => 'Edit'],
    ]"
>
    <x-card>
        <form method="POST" action="{{ route('admin.branches.update', $branch) }}" class="space-y-6">
            @csrf
            @method('PUT')
            @include('admin.branches._form', ['branch' => $branch])
            <div class="form-actions">
                <a href="{{ route('admin.branches.show', $branch) }}" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">Save changes</button>
            </div>
        </form>
    </x-card>
</x-layouts.app>
