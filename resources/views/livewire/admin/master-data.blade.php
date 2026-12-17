<section class="space-y-8" aria-labelledby="judul-halaman">
    <header>
        <p class="text-sm font-semibold uppercase tracking-wide text-teal-800">Administrasi</p>
        <h1 id="judul-halaman" class="mt-1 text-3xl font-bold tracking-tight text-slate-950">Data {{ $title }}</h1>
        <p class="mt-2 max-w-2xl text-slate-700">Kelola data {{ strtolower($title) }} klinik. Semua kolom bertanda wajib harus diisi.</p>
    </header>

    @if ($notice !== '')
        <p role="status" aria-live="polite" class="rounded-md border border-teal-800 bg-teal-50 p-3 text-teal-950">{{ $notice }}</p>
    @endif
    @error('form')
        <p role="alert" class="rounded-md border border-red-800 bg-red-50 p-3 text-red-950">{{ $message }}</p>
    @enderror

    @if ($resource === 'pengaturan')
        <section class="space-y-4 rounded-xl border border-slate-300 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="judul-pairing-layar">
            <div>
                <h2 id="judul-pairing-layar" class="text-xl font-semibold text-slate-950">Perangkat layar antrean</h2>
                <p class="mt-2 max-w-3xl text-sm text-slate-700">Buat tautan sekali pakai untuk memasangkan perangkat kiosk. Tautan berlaku 10 menit. Cookie perangkat berlaku 30 hari dan dapat dicabut kapan saja.</p>
            </div>
            <div class="flex flex-wrap gap-3">
                <button type="button" wire:click="createDisplayPairing" class="min-h-11 rounded-md bg-teal-800 px-4 font-semibold text-white hover:bg-teal-900 focus:outline-none focus:ring-2 focus:ring-teal-700 focus:ring-offset-2">Buat tautan pairing</button>
                <button type="button" wire:click="revokeDisplayPairings" wire:confirm="Cabut semua perangkat layar yang pernah dipasangkan?" class="min-h-11 rounded-md border border-red-800 px-4 font-semibold text-red-900 hover:bg-red-50 focus:outline-none focus:ring-2 focus:ring-red-800 focus:ring-offset-2">Cabut seluruh pairing</button>
            </div>
            @if ($displayPairingUrl !== '')
                <div>
                    <label for="display-pairing-url" class="mb-1 block font-medium text-slate-900">Tautan pairing, gunakan sebelum kedaluwarsa</label>
                    <input id="display-pairing-url" type="url" readonly value="{{ $displayPairingUrl }}" class="min-h-11 w-full rounded-md border border-slate-500 bg-slate-50 px-3 text-slate-950 focus:outline-none focus:ring-2 focus:ring-teal-700">
                    <p class="mt-1 text-sm text-slate-700">Tautan mengandung kredensial sementara. Masukkan hanya pada perangkat kiosk klinik dan hapus dari riwayat peramban setelah dipasangkan.</p>
                </div>
            @endif
        </section>
    @endif

    <section class="rounded-xl border border-slate-300 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="judul-formulir">
        <h2 id="judul-formulir" class="text-xl font-semibold text-slate-950">{{ $recordId === null ? 'Tambah data' : 'Ubah data' }}</h2>
        <form wire:submit="save" class="mt-5 grid gap-5 sm:grid-cols-2">
            @foreach ($fields as $field => $configuration)
                @php($inputId = 'field-'.$field)
                @if ($configuration['type'] === 'checkbox')
                    <div class="sm:col-span-2">
                        <label for="{{ $inputId }}" class="inline-flex min-h-11 items-center gap-3 font-medium text-slate-900">
                            <input id="{{ $inputId }}" type="checkbox" wire:model="form.{{ $field }}" class="size-5 rounded border-slate-500 text-teal-800 focus:ring-2 focus:ring-teal-700">
                            {{ $configuration['label'] }}
                        </label>
                        @error('form.'.$field)<p class="mt-1 text-sm text-red-800">{{ $message }}</p>@enderror
                    </div>
                @else
                    <div>
                        <label for="{{ $inputId }}" class="mb-1 block font-medium text-slate-900">{{ $configuration['label'] }}</label>
                        @if ($configuration['type'] === 'select')
                            <select id="{{ $inputId }}" wire:model="form.{{ $field }}" @if (!empty($configuration['nullable'])) aria-describedby="hint-{{ $field }}" @endif aria-invalid="@error('form.'.$field) true @else false @enderror" class="min-h-11 w-full rounded-md border border-slate-500 bg-white px-3 text-slate-950 focus:border-teal-800 focus:outline-none focus:ring-2 focus:ring-teal-700">
                                @if (!empty($configuration['nullable']))<option value="">Tidak dipilih</option>@else<option value="">Pilih {{ strtolower($configuration['label']) }}</option>@endif
                                @foreach ($this->optionsFor($field) as $optionValue => $optionLabel)
                                    <option value="{{ $optionValue }}">{{ $optionLabel }}</option>
                                @endforeach
                            </select>
                            @if (!empty($configuration['nullable']))<p id="hint-{{ $field }}" class="mt-1 text-sm text-slate-700">Boleh dikosongkan.</p>@endif
                        @else
                            <input id="{{ $inputId }}" type="{{ $configuration['type'] }}" wire:model="form.{{ $field }}" @if (!empty($configuration['nullable'])) aria-describedby="hint-{{ $field }}" @endif aria-invalid="@error('form.'.$field) true @else false @enderror" class="min-h-11 w-full rounded-md border border-slate-500 bg-white px-3 text-slate-950 focus:border-teal-800 focus:outline-none focus:ring-2 focus:ring-teal-700">
                            @if (!empty($configuration['nullable']))<p id="hint-{{ $field }}" class="mt-1 text-sm text-slate-700">Boleh dikosongkan.</p>@endif
                        @endif
                        @error('form.'.$field)<p role="alert" class="mt-1 text-sm font-medium text-red-800">{{ $message }}</p>@enderror
                    </div>
                @endif
            @endforeach
            <div class="flex flex-wrap items-center gap-3 sm:col-span-2">
                <button type="submit" class="min-h-11 rounded-md bg-teal-800 px-5 font-semibold text-white hover:bg-teal-900 focus:outline-none focus:ring-2 focus:ring-teal-700 focus:ring-offset-2">Simpan</button>
                @if ($recordId !== null)
                    <button type="button" wire:click="cancel" class="min-h-11 rounded-md border border-slate-500 bg-white px-5 font-semibold text-slate-900 hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-teal-700 focus:ring-offset-2">Batal mengubah</button>
                @endif
            </div>
        </form>
    </section>

    <section class="space-y-3" aria-labelledby="judul-daftar">
        <h2 id="judul-daftar" class="text-xl font-semibold text-slate-950">Daftar {{ strtolower($title) }}</h2>
        <div class="overflow-x-auto rounded-xl border border-slate-300 bg-white shadow-sm">
            <table class="min-w-full divide-y divide-slate-300 text-left text-sm">
                <caption class="sr-only">Data {{ strtolower($title) }} yang telah tersimpan</caption>
                <thead class="bg-slate-100 text-slate-900">
                    <tr>
                        @foreach ($columns as $label)
                            <th scope="col" class="px-4 py-3 font-semibold">{{ $label }}</th>
                        @endforeach
                        <th scope="col" class="px-4 py-3 font-semibold">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse ($records as $record)
                        <tr class="align-top">
                            @foreach ($columns as $column => $label)
                                <td class="px-4 py-3 text-slate-800">
                                    @if ($column === 'is_active')
                                        {{ $record->is_active ? 'Aktif' : 'Tidak aktif' }}
                                    @elseif ($column === 'day_of_week')
                                        {{ $this->dayLabel($record->day_of_week) }}
                                    @else
                                        {{ data_get($record, $column) ?? '—' }}
                                    @endif
                                </td>
                            @endforeach
                            <td class="flex flex-wrap gap-3 px-4 py-3">
                                <button type="button" wire:click="edit({{ $record->id }})" class="min-h-11 rounded px-2 font-semibold text-teal-900 underline underline-offset-2 focus:outline-2 focus:outline-offset-2 focus:outline-teal-700">Ubah</button>
                                <button type="button" wire:click="delete({{ $record->id }})" wire:confirm="Hapus data ini? Tindakan ini tidak dapat dibatalkan." class="min-h-11 rounded px-2 font-semibold text-red-800 underline underline-offset-2 focus:outline-2 focus:outline-offset-2 focus:outline-red-800">Hapus</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ count($columns) + 1 }}" class="px-4 py-8 text-center text-slate-700">Belum ada data.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <nav aria-label="Halaman daftar data">{{ $records->links() }}</nav>
    </section>
</section>
