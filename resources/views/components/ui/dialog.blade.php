@props(['id', 'title', 'description' => null, 'sheet' => false])

<dialog id="{{ $id }}" {{ $attributes->class([
    'ui-dialog w-full max-w-lg rounded-2xl p-0',
    'ui-mobile-sheet md:hidden' => $sheet,
]) }} aria-labelledby="{{ $id }}-title" @if ($description) aria-describedby="{{ $id }}-description" @endif>
    <div class="p-5 sm:p-6">
        <div class="mb-5 flex items-start justify-between gap-4">
            <div>
                <h2 id="{{ $id }}-title" class="text-lg font-bold text-foreground">{{ $title }}</h2>
                @if ($description)
                    <p id="{{ $id }}-description" class="mt-1 text-sm leading-6 text-muted-foreground">{{ $description }}</p>
                @endif
            </div>
            <button type="button" data-dialog-close class="inline-flex size-11 shrink-0 items-center justify-center rounded-lg text-muted-foreground hover:bg-muted hover:text-foreground" aria-label="Tutup dialog">
                <x-icon name="close" />
            </button>
        </div>
        {{ $slot }}
    </div>
</dialog>
