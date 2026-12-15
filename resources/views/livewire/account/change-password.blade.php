<section class="mx-auto max-w-xl space-y-6" aria-labelledby="judul-kata-sandi">
    <header>
        <p class="text-sm font-semibold uppercase tracking-wide text-teal-800">Akun saya</p>
        <h1 id="judul-kata-sandi" class="mt-1 text-3xl font-bold text-slate-950">Ubah kata sandi</h1>
    </header>
    @if ($notice !== '')<p role="status" aria-live="polite" class="rounded-md border border-teal-800 bg-teal-50 p-3 text-teal-950">{{ $notice }}</p>@endif
    <form wire:submit="save" class="space-y-5 rounded-xl border border-slate-300 bg-white p-6 shadow-sm">
        <div>
            <label for="currentPassword" class="mb-1 block font-medium text-slate-900">Kata sandi saat ini</label>
            <input id="currentPassword" type="password" wire:model="currentPassword" autocomplete="current-password" required class="min-h-11 w-full rounded-md border border-slate-500 px-3 focus:outline-none focus:ring-2 focus:ring-teal-700">
            @error('currentPassword')<p role="alert" class="mt-1 text-sm text-red-800">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="password" class="mb-1 block font-medium text-slate-900">Kata sandi baru</label>
            <input id="password" type="password" wire:model="password" autocomplete="new-password" required class="min-h-11 w-full rounded-md border border-slate-500 px-3 focus:outline-none focus:ring-2 focus:ring-teal-700">
            <p class="mt-1 text-sm text-slate-700">Gunakan sedikitnya 12 karakter.</p>
            @error('password')<p role="alert" class="mt-1 text-sm text-red-800">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="password_confirmation" class="mb-1 block font-medium text-slate-900">Ulangi kata sandi baru</label>
            <input id="password_confirmation" type="password" wire:model="password_confirmation" autocomplete="new-password" required class="min-h-11 w-full rounded-md border border-slate-500 px-3 focus:outline-none focus:ring-2 focus:ring-teal-700">
        </div>
        <button type="submit" class="min-h-11 rounded-md bg-teal-800 px-5 font-semibold text-white hover:bg-teal-900 focus:outline-none focus:ring-2 focus:ring-teal-700 focus:ring-offset-2">Simpan kata sandi</button>
    </form>
</section>
