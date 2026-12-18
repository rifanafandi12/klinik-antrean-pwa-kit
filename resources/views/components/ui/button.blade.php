@props(['variant' => 'primary', 'size' => 'md', 'type' => 'button'])

@php
    $variants = [
        'primary' => 'bg-primary text-primary-foreground hover:brightness-95',
        'secondary' => 'border border-border bg-surface text-foreground hover:bg-muted',
        'ghost' => 'text-foreground hover:bg-muted',
        'destructive' => 'bg-destructive text-destructive-foreground hover:brightness-95',
        'link' => 'text-primary underline-offset-4 hover:underline',
    ];
    $sizes = [
        'sm' => 'min-h-10 rounded-lg px-3 text-sm',
        'md' => 'min-h-11 rounded-lg px-4 text-sm',
        'lg' => 'min-h-12 rounded-xl px-5 text-base',
        'icon' => 'size-11 rounded-lg p-2',
    ];
@endphp

<button type="{{ $type }}" {{ $attributes->class([
    'inline-flex items-center justify-center gap-2 font-semibold transition focus-visible:outline-offset-2 disabled:cursor-not-allowed disabled:opacity-50',
    $variants[$variant] ?? $variants['primary'],
    $sizes[$size] ?? $sizes['md'],
]) }}>
    {{ $slot }}
</button>
