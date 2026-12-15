<section class="space-y-8" aria-labelledby="judul-pengguna">
    <header>
        <p class="text-sm font-semibold uppercase tracking-wide text-teal-800">Administrasi</p>
        <h1 id="judul-pengguna" class="mt-1 text-3xl font-bold text-slate-950">Manajemen pengguna</h1>
        <p class="mt-2 max-w-2xl text-slate-700">Buat akun petugas dan atur perannya. Pengguna yang tidak aktif tidak dapat masuk.</p>
    </header>

    @if ($notice !== '')<p role="status" aria-live="polite" class="rounded-md border border-teal-800 bg-teal-50 p-3 text-teal-950">{{ $notice }}</p>@endif
    @error('form')<p role="alert" class="rounded-md border border-red-800 bg-red-50 p-3 text-red-950">{{ $message }}</p>@enderror

    <section class="rounded-xl border border-slate-300 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="judul-form-pengguna">
        <h2 id="judul-form-pengguna" class="text-xl font-semibold text-slate-950">{{ $editingId === null ? 'Buat akun' : 'Ubah akun' }}</h2>
        <form wire:submit="save" class="mt-5 grid gap-5 sm:grid-cols-2">
            <div>
                <label for="user-name" class="mb-1 block font-medium text-slate-900">Nama</label>
                <input id="user-name" type="text" wire:model="form.name" autocomplete="name" required class="min-h-11 w-full rounded-md border border-slate-500 px-3 focus:outline-none focus:ring-2 focus:ring-teal-700">
                @error('form.name')<p role="alert" class="mt-1 text-sm text-red-800">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="user-email" class="mb-1 block font-medium text-slate-900">Alamat surel</label>
                <input id="user-email" type="email" wire:model="form.email" autocomplete="email" required class="min-h-11 w-full rounded-md border border-slate-500 px-3 focus:outline-none focus:ring-2 focus:ring-teal-700">
                @error('form.email')<p role="alert" class="mt-1 text-sm text-red-800">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="user-role" class="mb-1 block font-medium text-slate-900">Peran</label>
                <select id="user-role" wire:model="form.role" required class="min-h-11 w-full rounded-md border border-slate-500 bg-white px-3 focus:outline-none focus:ring-2 focus:ring-teal-700">
                    @foreach ($this->roles() as $role)
                        <option value="{{ $role->value }}">{{ $role->label() }}</option>
                    @endforeach
                </select>
                @error('form.role')<p role="alert" class="mt-1 text-sm text-red-800">{{ $message }}</p>@enderror
            </div>
            @if ($editingId === null)
                <div>
                    <label for="user-password" class="mb-1 block font-medium text-slate-900">Kata sandi awal</label>
                    <input id="user-password" type="password" wire:model="form.password" autocomplete="new-password" required class="min-h-11 w-full rounded-md border border-slate-500 px-3 focus:outline-none focus:ring-2 focus:ring-teal-700">
                    <p class="mt-1 text-sm text-slate-700">Sedikitnya 12 karakter.</p>
                    @error('form.password')<p role="alert" class="mt-1 text-sm text-red-800">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="user-password-confirmation" class="mb-1 block font-medium text-slate-900">Ulangi kata sandi awal</label>
                    <input id="user-password-confirmation" type="password" wire:model="form.password_confirmation" autocomplete="new-password" required class="min-h-11 w-full rounded-md border border-slate-500 px-3 focus:outline-none focus:ring-2 focus:ring-teal-700">
                </div>
            @else
                <div class="flex items-center">
                    <label for="user-active" class="inline-flex min-h-11 items-center gap-3 font-medium text-slate-900">
                        <input id="user-active" type="checkbox" wire:model="form.is_active" class="size-5 rounded border-slate-500 text-teal-800 focus:ring-2 focus:ring-teal-700">
                        Akun aktif
                    </label>
                </div>
            @endif
            <div class="flex flex-wrap gap-3 sm:col-span-2">
                <button type="submit" class="min-h-11 rounded-md bg-teal-800 px-5 font-semibold text-white hover:bg-teal-900 focus:outline-none focus:ring-2 focus:ring-teal-700 focus:ring-offset-2">Simpan</button>
                @if ($editingId !== null)
                    <button type="button" wire:click="cancel" class="min-h-11 rounded-md border border-slate-500 px-5 font-semibold text-slate-900 hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-teal-700">Batal mengubah</button>
                @endif
            </div>
        </form>
    </section>

    <section class="space-y-3" aria-labelledby="daftar-pengguna">
        <h2 id="daftar-pengguna" class="text-xl font-semibold text-slate-950">Daftar pengguna</h2>
        <div class="overflow-x-auto rounded-xl border border-slate-300 bg-white shadow-sm">
            <table class="min-w-full divide-y divide-slate-300 text-left text-sm">
                <caption class="sr-only">Daftar akun petugas</caption>
                <thead class="bg-slate-100"><tr>
                    <th scope="col" class="px-4 py-3">Nama</th><th scope="col" class="px-4 py-3">Alamat surel</th>
                    <th scope="col" class="px-4 py-3">Peran</th><th scope="col" class="px-4 py-3">Status</th>
                    <th scope="col" class="px-4 py-3">Masuk terakhir</th><th scope="col" class="px-4 py-3">Tindakan</th>
                </tr></thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse ($records as $user)
                        <tr>
                            <td class="px-4 py-3">{{ $user->name }}</td><td class="px-4 py-3">{{ $user->email }}</td>
                            <td class="px-4 py-3">{{ $user->role->label() }}</td><td class="px-4 py-3">{{ $user->is_active ? 'Aktif' : 'Tidak aktif' }}</td>
                            <td class="px-4 py-3">{{ $user->last_login_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') ?? 'Belum pernah' }}</td>
                            <td class="px-4 py-3"><button type="button" wire:click="edit({{ $user->id }})" class="min-h-11 rounded px-2 font-semibold text-teal-900 underline underline-offset-2 focus:outline-2 focus:outline-offset-2 focus:outline-teal-700">Ubah</button></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-8 text-center text-slate-700">Belum ada pengguna.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <nav aria-label="Halaman daftar pengguna">{{ $records->links() }}</nav>
    </section>
</section>
