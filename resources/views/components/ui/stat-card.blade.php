@props(['title', 'value', 'icon', 'hint' => null, 'tone' => 'primary'])

<article class="ui-card ui-stat-gradient min-w-0 p-4 sm:p-5">
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <p class="text-sm font-medium text-muted-foreground">{{ $title }}</p>
            <p class="mt-3 text-3xl font-bold tracking-tight text-foreground tabular-nums sm:text-4xl">{{ $value }}</p>
            @if ($hint)
                <p class="mt-2 text-xs leading-5 text-muted-foreground">{{ $hint }}</p>
            @endif
        </div>
        <span @class([
            'ui-icon-tint inline-flex size-11 shrink-0 items-center justify-center rounded-xl',
            'text-success' => $tone === 'success',
            'text-warning' => $tone === 'warning',
            'text-destructive' => $tone === 'destructive',
        ])>
            <x-icon :name="$icon" class="size-5" />
        </span>
    </div>
</article>
