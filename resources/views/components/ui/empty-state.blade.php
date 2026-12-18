@props(['title', 'description', 'icon' => 'sparkles'])

<div {{ $attributes->class('flex min-h-44 flex-col items-center justify-center rounded-xl border border-dashed border-border bg-surface-raised px-5 py-8 text-center') }}>
    <span class="ui-icon-tint mb-3 inline-flex size-11 items-center justify-center rounded-xl">
        <x-icon :name="$icon" class="size-5" />
    </span>
    <h3 class="font-semibold text-foreground">{{ $title }}</h3>
    <p class="mt-1 max-w-md text-sm leading-6 text-muted-foreground">{{ $description }}</p>
    @if (isset($slot) && trim((string) $slot) !== '')
        <div class="mt-4">{{ $slot }}</div>
    @endif
</div>
