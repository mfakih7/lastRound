<x-layouts.app
    title="Edit {{ $class->name }}"
    :breadcrumbs="[
        ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
        ['label' => 'Classes', 'url' => route('admin.classes.index')],
        ['label' => $class->name, 'url' => route('admin.classes.show', $class)],
        ['label' => 'Edit'],
    ]"
>
    <x-card>
        <form method="POST" action="{{ route('admin.classes.update', $class) }}" class="space-y-6">
            @csrf
            @method('PUT')
            @include('admin.classes._form', ['class' => $class])
            <p class="text-sm text-muted">
                Upcoming sessions without attendance follow the new days, times, dates and coach. Past sessions and sessions with attendance are kept as they are.
            </p>
            <div class="form-actions">
                <a href="{{ route('admin.classes.show', $class) }}" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">Save changes</button>
            </div>
        </form>
    </x-card>
</x-layouts.app>
