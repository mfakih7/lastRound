<x-menu>
    <x-menu.item :href="route('admin.branches.show', $branch)">
        <x-icon name="eye" class="h-4 w-4" />
        View
    </x-menu.item>
    <x-menu.item :href="route('admin.branches.edit', $branch)">
        <x-icon name="pencil" class="h-4 w-4" />
        Edit
    </x-menu.item>
    @if ($branch->is_active)
        <form method="POST" action="{{ route('admin.branches.deactivate', $branch) }}" onsubmit="return confirm('Deactivate this branch? It will no longer be available for new assignments.')">
            @csrf
            <button type="submit" class="menu-item" title="Deactivate">
                <x-icon name="ban" class="h-4 w-4" />
                Deactivate
            </button>
        </form>
    @else
        <form method="POST" action="{{ route('admin.branches.activate', $branch) }}">
            @csrf
            <button type="submit" class="menu-item" title="Activate">
                <x-icon name="check" class="h-4 w-4" />
                Activate
            </button>
        </form>
    @endif
    @if ($branch->canBeDeleted())
        <form method="POST" action="{{ route('admin.branches.destroy', $branch) }}" onsubmit="return confirm('Delete this branch? This cannot be undone.')">
            @csrf
            @method('DELETE')
            <button type="submit" class="menu-item menu-item-danger" title="Delete">
                <x-icon name="trash" class="h-4 w-4" />
                Delete
            </button>
        </form>
    @else
        <button type="button" class="menu-item menu-item-disabled" title="Cannot delete because clients, coaches, or sessions are linked to this branch." disabled>
            <x-icon name="trash" class="h-4 w-4" />
            Delete
            <span class="sr-only">Delete unavailable</span>
        </button>
    @endif
</x-menu>
