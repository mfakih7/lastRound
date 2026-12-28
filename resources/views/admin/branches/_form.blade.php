@php
    $branch ??= null;
@endphp

<x-form.section title="Branch details">
    <div class="grid gap-4 sm:grid-cols-2">
        <x-form.input name="name" label="Name" :value="$branch?->name" required />
        <x-form.input name="phone" label="Phone" :value="$branch?->phone" />
        <div class="sm:col-span-2">
            <x-form.input name="address" label="Address" :value="$branch?->address" />
        </div>
        <div class="flex items-end pb-1">
            <x-form.checkbox name="is_active" label="Active" :checked="old('is_active', $branch?->is_active ?? true)" />
        </div>
    </div>
</x-form.section>
