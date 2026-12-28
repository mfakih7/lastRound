<x-layouts.app
    title="Add class"
    :breadcrumbs="[
        ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
        ['label' => 'Classes', 'url' => route('admin.classes.index')],
        ['label' => 'Add'],
    ]"
>
    <x-card>
        <form method="POST" action="{{ route('admin.classes.store') }}" class="space-y-6">
            @csrf
            @include('admin.classes._form')
            <div class="form-actions">
                <a href="{{ route('admin.classes.index') }}" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">Save class</button>
            </div>
        </form>
    </x-card>
</x-layouts.app>
