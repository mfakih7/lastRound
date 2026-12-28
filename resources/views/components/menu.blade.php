@props([
    'label' => 'More actions',
    'align' => 'right',
])

<div {{ $attributes->class(['relative inline-flex']) }} data-menu data-menu-align="{{ $align === 'left' ? 'left' : 'right' }}">
    <button
        type="button"
        class="btn-icon"
        data-menu-button
        aria-haspopup="true"
        aria-expanded="false"
        aria-label="{{ $label }}"
        title="{{ $label }}"
    >
        <x-icon name="dots" class="h-4 w-4" />
        <span class="sr-only">{{ $label }}</span>
    </button>
    <div class="menu-panel menu-panel-floating hidden" data-menu-panel>
        {{ $slot }}
    </div>
</div>
