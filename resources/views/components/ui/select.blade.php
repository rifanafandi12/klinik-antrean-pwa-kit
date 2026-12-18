@props(['id', 'label', 'name' => null, 'hint' => null, 'error' => null])

@php($message = $error ?? ($name ? $errors->first($name) : null))

<div class="space-y-1.5">
    <label for="{{ $id }}" class="block text-sm font-semibold text-foreground">
        {{ $label }}
        @if ($attributes->get('required')) <span aria-hidden="true" class="text-destructive">*</span> @endif
    </label>
    <select id="{{ $id }}" @if ($name) name="{{ $name }}" @endif @if ($message) aria-invalid="true" aria-describedby="{{ $id }}-error" @elseif ($hint) aria-describedby="{{ $id }}-hint" @endif {{ $attributes->class('min-h-11 w-full rounded-xl border border-border bg-surface px-3 text-foreground shadow-sm focus-visible:border-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring') }}>
        {{ $slot }}
    </select>
    @if ($hint)
        <p id="{{ $id }}-hint" class="text-xs leading-5 text-muted-foreground">{{ $hint }}</p>
    @endif
    @if ($message)
        <p id="{{ $id }}-error" class="text-sm font-medium text-destructive" role="alert">{{ $message }}</p>
    @endif
</div>
