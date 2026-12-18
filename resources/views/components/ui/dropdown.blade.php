@props(['label'])

<details {{ $attributes->class('relative') }}>
    <summary class="flex min-h-11 cursor-pointer list-none items-center gap-2 rounded-xl border border-border bg-surface px-3 py-2 text-sm font-semibold text-foreground shadow-card hover:bg-muted focus-visible:outline-offset-2 [&::-webkit-details-marker]:hidden">
        {{ $label }}
        <x-icon name="menu" class="size-4 text-muted-foreground" />
    </summary>
    <div class="absolute right-0 z-30 mt-2 min-w-52 rounded-xl border border-border bg-surface p-2 text-foreground shadow-card-raised">
        {{ $slot }}
    </div>
</details>
