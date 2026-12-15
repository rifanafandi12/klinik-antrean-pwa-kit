<section class="space-y-8" aria-labelledby="judul-audit">
    <header>
        <p class="text-sm font-semibold uppercase tracking-wide text-teal-800">Administrasi</p>
        <h1 id="judul-audit" class="mt-1 text-3xl font-bold text-slate-950">Riwayat aktivitas</h1>
        <p class="mt-2 max-w-2xl text-slate-700">Catatan ini hanya dapat dibaca dan tidak menampilkan kata sandi atau nilai data pribadi.</p>
    </header>

    <form wire:submit="applyFilters" class="grid gap-4 rounded-xl border border-slate-300 bg-white p-5 sm:grid-cols-2 lg:grid-cols-4">
        <div>
            <label for="filter-user" class="mb-1 block font-medium text-slate-900">Pengguna</label>
            <select id="filter-user" wire:model="userId" class="min-h-11 w-full rounded-md border border-slate-500 bg-white px-3 focus:outline-none focus:ring-2 focus:ring-teal-700">
                <option value="">Semua pengguna</option>
                @foreach ($users as $user)<option value="{{ $user->id }}">{{ $user->name }}</option>@endforeach
            </select>
            @error('userId')<p role="alert" class="mt-1 text-sm text-red-800">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="filter-action" class="mb-1 block font-medium text-slate-900">Jenis aktivitas</label>
            <select id="filter-action" wire:model="actionFilter" class="min-h-11 w-full rounded-md border border-slate-500 bg-white px-3 focus:outline-none focus:ring-2 focus:ring-teal-700">
                <option value="">Semua aktivitas</option>
                @foreach ($this->actions() as $action => $label)<option value="{{ $action }}">{{ $label }}</option>@endforeach
            </select>
            @error('actionFilter')<p role="alert" class="mt-1 text-sm text-red-800">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="filter-from" class="mb-1 block font-medium text-slate-900">Dari tanggal</label>
            <input id="filter-from" type="date" wire:model="dateFrom" class="min-h-11 w-full rounded-md border border-slate-500 px-3 focus:outline-none focus:ring-2 focus:ring-teal-700">
            @error('dateFrom')<p role="alert" class="mt-1 text-sm text-red-800">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="filter-to" class="mb-1 block font-medium text-slate-900">Sampai tanggal</label>
            <input id="filter-to" type="date" wire:model="dateTo" class="min-h-11 w-full rounded-md border border-slate-500 px-3 focus:outline-none focus:ring-2 focus:ring-teal-700">
            @error('dateTo')<p role="alert" class="mt-1 text-sm text-red-800">{{ $message }}</p>@enderror
        </div>
        <div class="flex flex-wrap gap-3 lg:col-span-4">
            <button type="submit" class="min-h-11 rounded-md bg-teal-800 px-5 font-semibold text-white hover:bg-teal-900 focus:outline-none focus:ring-2 focus:ring-teal-700 focus:ring-offset-2">Terapkan filter</button>
            <button type="button" wire:click="clearFilters" class="min-h-11 rounded-md border border-slate-500 px-5 font-semibold text-slate-900 hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-teal-700">Hapus filter</button>
        </div>
    </form>

    <div class="overflow-x-auto rounded-xl border border-slate-300 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-slate-300 text-left text-sm">
            <caption class="sr-only">Riwayat aktivitas pengguna</caption>
            <thead class="bg-slate-100"><tr>
                <th scope="col" class="px-4 py-3">Waktu</th><th scope="col" class="px-4 py-3">Pengguna</th>
                <th scope="col" class="px-4 py-3">Aktivitas</th><th scope="col" class="px-4 py-3">Objek</th>
                <th scope="col" class="px-4 py-3">Alamat IP</th><th scope="col" class="px-4 py-3">Kolom berubah</th>
            </tr></thead>
            <tbody class="divide-y divide-slate-200">
                @forelse ($records as $record)
                    <tr>
                        <td class="whitespace-nowrap px-4 py-3">{{ $record->created_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i:s') }}</td>
                        <td class="px-4 py-3">{{ $record->user?->name ?? 'Tidak diketahui' }}</td>
                        <td class="px-4 py-3 font-medium">{{ $this->actionLabel($record->action) }}</td>
                        <td class="px-4 py-3">{{ $record->auditable_type ? class_basename($record->auditable_type).' #'.$record->auditable_id : '—' }}</td>
                        <td class="px-4 py-3">{{ $record->ip_address ?? '—' }}</td>
                        <td class="px-4 py-3">{{ implode(', ', $record->metadata['fields'] ?? []) ?: '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-slate-700">Belum ada aktivitas yang cocok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <nav aria-label="Halaman riwayat aktivitas">{{ $records->links() }}</nav>
</section>
