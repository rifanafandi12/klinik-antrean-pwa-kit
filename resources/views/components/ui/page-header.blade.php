@props(['title', 'description' => null, 'eyebrow' => null])

<header {{ $attributes->class('mb-6 flex flex-col gap-4 sm:mb-8 sm:flex-row sm:items-end sm:justify-between') }}>
    <div>
        @if ($eyebrow)
            <p class="mb-2 text-xs font-bold uppercase tracking-[0.16em] text-primary">{{ $eyebrow }}</p>
        @endif
        <h1 class="text-2xl font-bold tracking-tight text-foreground sm:text-3xl">{{ $title }}</h1>
        @if ($description)
            <p class="mt-2 max-w-2xl text-sm leading-6 text-muted-foreground sm:text-base">{{ $description }}</p>
        @endif
    </div>
    @if (isset($actions))
        <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
    @endif
</header>
