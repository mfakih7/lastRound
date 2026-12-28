<x-menu>
    <x-menu.item :href="route('admin.classes.show', $class)">
        <x-icon name="eye" class="h-4 w-4" />
        View
    </x-menu.item>
    <x-menu.item :href="route('admin.classes.edit', $class)">
        <x-icon name="pencil" class="h-4 w-4" />
        Edit
    </x-menu.item>
    @if ($class->is_active)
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
