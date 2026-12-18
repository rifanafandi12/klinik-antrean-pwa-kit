<section class="ui-card p-6 sm:p-8" aria-labelledby="judul-login">
    <div class="mb-7">
        <span class="ui-icon-tint mb-5 flex size-12 items-center justify-center rounded-xl"><x-icon name="shield" class="size-6" /></span>
        <p class="text-xs font-bold uppercase tracking-[0.16em] text-primary">Area petugas</p>
        <h1 id="judul-login" class="mt-2 text-2xl font-bold tracking-tight text-foreground">Masuk ke ruang kerja</h1>
        <p class="mt-2 text-sm leading-6 text-muted-foreground">Gunakan akun yang diberikan oleh administrator klinik.</p>
    </div>
    <form wire:submit="login" class="space-y-5">
        <x-ui.input id="email" label="Alamat surel" name="email" type="email" wire:model="email" autocomplete="username" required />
        <x-ui.input id="password" label="Kata sandi" name="password" type="password" wire:model="password" autocomplete="current-password" required />
        <x-ui.button type="submit" size="lg" class="w-full" wire:loading.attr="disabled" wire:target="login">
            <span wire:loading.remove wire:target="login">Masuk</span>
            <span wire:loading wire:target="login">Memeriksa akun...</span>
            <x-icon name="arrow-right" class="size-4" />
        </x-ui.button>
    </form>
    <p class="mt-6 border-t border-border pt-5 text-xs leading-5 text-muted-foreground">Halaman ini hanya untuk petugas yang memiliki akun aktif.</p>
</section>
