<section class="mx-auto max-w-4xl space-y-6" aria-labelledby="judul-daftar-kunjungan">
    <header>
        <p class="text-sm font-semibold uppercase tracking-wide text-teal-800">Pendaftaran loket</p>
        <h1 id="judul-daftar-kunjungan" class="mt-1 text-3xl font-bold text-slate-950">Daftarkan kunjungan</h1>
        <ol class="mt-4 grid gap-2 text-sm sm:grid-cols-3" aria-label="Langkah pendaftaran">
            @foreach ([1 => 'Pilih pasien', 2 => 'Pilih layanan', 3 => 'Konfirmasi'] as $number => $label)
                <li @class(['rounded-md border px-3 py-2 font-semibold', 'border-teal-800 bg-teal-50 text-teal-950' => $step === $number, 'border-slate-300 bg-white text-slate-700' => $step !== $number])>
                    Langkah {{ $number }}: {{ $label }}
                </li>
            @endforeach
        </ol>
    </header>

    @if ($notice !== '')
        <div role="status" class="rounded-md border border-green-700 bg-green-50 p-4 text-green-950">
            <p class="font-semibold">{{ $notice }}</p>
            <p class="mt-1">Nomor antrean akan tersedia setelah fitur pengelolaan antrean diaktifkan.</p>
        </div>
    @endif

    @if ($step === 1 && $registeredVisitId === null)
        <form wire:submit="search" class="space-y-4 rounded-xl border border-slate-300 bg-white p-5">
            <div>
                <label for="visit-patient-search" class="mb-1 block font-medium text-slate-900">Cari pasien</label>
                <input id="visit-patient-search" type="search" wire:model="searchTerm" autocomplete="off" required class="min-h-11 w-full rounded-md border border-slate-500 px-3 focus:outline-none focus:ring-2 focus:ring-teal-700">
                @error('searchTerm')<p role="alert" class="mt-1 text-sm text-red-800">{{ $message }}</p>@enderror
            </div>
            <div class="flex flex-wrap gap-3">
                <button type="submit" class="min-h-11 rounded-md bg-teal-800 px-5 font-semibold text-white hover:bg-teal-900 focus:outline-none focus:ring-2 focus:ring-teal-700">Cari pasien</button>
                <a href="{{ route('patients.create') }}" class="inline-flex min-h-11 items-center rounded-md border border-teal-800 px-5 font-semibold text-teal-900 focus:outline-none focus:ring-2 focus:ring-teal-700">Daftarkan pasien baru</a>
            </div>
            @if ($patients !== [])
                <ul class="divide-y divide-slate-200 rounded-md border border-slate-300" aria-label="Hasil pencarian pasien">
                    @foreach ($patients as $patient)
                        <li class="flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <p class="font-semibold text-slate-950">{{ $patient['full_name'] }}</p>
                                <p class="text-sm text-slate-700">{{ $patient['patient_number'] }} · Telepon {{ $patient['phone'] }} · NIK {{ $patient['nik'] }}</p>
                            </div>
                            <button type="button" wire:click="selectPatient({{ $patient['id'] }})" class="min-h-11 rounded-md border border-teal-800 px-4 font-semibold text-teal-900 focus:outline-none focus:ring-2 focus:ring-teal-700">Pilih pasien</button>
                        </li>
                    @endforeach
                </ul>
            @endif
        </form>
    @elseif ($step === 2 && $registeredVisitId === null)
        <form wire:submit="next" class="space-y-5 rounded-xl border border-slate-300 bg-white p-5 sm:p-7">
            @if ($patient = $this->selectedPatient())
                <div class="rounded-md bg-slate-100 p-4">
                    <p class="font-semibold text-slate-950">{{ $patient['full_name'] }}</p>
                    <p class="text-sm text-slate-700">{{ $patient['patient_number'] }} · Telepon {{ $patient['phone'] }} · NIK {{ $patient['nik'] }}</p>
                </div>
            @endif
            <div>
                <label for="visit-poli" class="mb-1 block font-medium text-slate-900">Poli</label>
                <select id="visit-poli" wire:model.live="poliId" required class="min-h-11 w-full rounded-md border border-slate-500 bg-white px-3 focus:outline-none focus:ring-2 focus:ring-teal-700">
                    <option value="">Pilih poli</option>
                    @foreach ($this->polis() as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach
                </select>
                @error('poliId')<p role="alert" class="mt-1 text-sm text-red-800">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="visit-date" class="mb-1 block font-medium text-slate-900">Tanggal kunjungan</label>
                <input id="visit-date" type="date" wire:model.live="visitDate" min="{{ now()->toDateString() }}" required class="min-h-11 w-full rounded-md border border-slate-500 px-3 focus:outline-none focus:ring-2 focus:ring-teal-700">
                @error('visitDate')<p role="alert" class="mt-1 text-sm text-red-800">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="visit-doctor" class="mb-1 block font-medium text-slate-900">Dokter <span class="font-normal text-slate-700">(opsional)</span></label>
                <select id="visit-doctor" wire:model="doctorId" class="min-h-11 w-full rounded-md border border-slate-500 bg-white px-3 focus:outline-none focus:ring-2 focus:ring-teal-700">
                    <option value="">Tidak memilih dokter</option>
                    @foreach ($this->doctors() as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach
                </select>
                @error('doctorId')<p role="alert" class="mt-1 text-sm text-red-800">{{ $message }}</p>@enderror
            </div>
            <fieldset class="rounded-md border border-slate-300 bg-slate-50 p-4">
                <legend class="px-1 font-semibold text-slate-950">Pemberitahuan privasi</legend>
                <p class="text-sm leading-6 text-slate-800">Data kunjungan digunakan untuk pendaftaran dan antrean. Sistem tidak menyimpan data pemeriksaan medis.</p>
                <label for="visit-privacy-consent" class="mt-3 flex min-h-11 items-center gap-3 font-medium text-slate-900">
                    <input id="visit-privacy-consent" type="checkbox" wire:model="privacyConsent" class="size-5 accent-teal-800 focus:ring-2 focus:ring-teal-700">
                    Pemberitahuan privasi telah disampaikan dan disetujui.
                </label>
                @error('privacyConsent')<p role="alert" class="mt-1 text-sm text-red-800">{{ $message }}</p>@enderror
            </fieldset>
            <div class="flex flex-wrap gap-3">
                <button type="button" wire:click="back" class="min-h-11 rounded-md border border-slate-500 px-5 font-semibold text-slate-900 focus:outline-none focus:ring-2 focus:ring-teal-700">Kembali</button>
                <button type="submit" class="min-h-11 rounded-md bg-teal-800 px-5 font-semibold text-white hover:bg-teal-900 focus:outline-none focus:ring-2 focus:ring-teal-700">Lanjutkan</button>
            </div>
        </form>
    @elseif ($step === 3 && $registeredVisitId === null)
        @if ($patient = $this->selectedPatient())
            <div class="space-y-5 rounded-xl border border-slate-300 bg-white p-5 sm:p-7">
                <h2 class="text-xl font-bold text-slate-950">Periksa data pendaftaran</h2>
                <dl class="grid gap-4 sm:grid-cols-2">
                    <div><dt class="text-sm font-medium text-slate-700">Pasien</dt><dd class="mt-1 font-semibold text-slate-950">{{ $patient['full_name'] }} ({{ $patient['patient_number'] }})</dd></div>
                    <div><dt class="text-sm font-medium text-slate-700">Poli</dt><dd class="mt-1 text-slate-950">{{ $this->selectedPoli() }}</dd></div>
                    <div><dt class="text-sm font-medium text-slate-700">Tanggal kunjungan</dt><dd class="mt-1 text-slate-950">{{ \Carbon\CarbonImmutable::parse($visitDate)->locale('id')->translatedFormat('l, d F Y') }}</dd></div>
                    <div><dt class="text-sm font-medium text-slate-700">Dokter</dt><dd class="mt-1 text-slate-950">{{ $this->selectedDoctor() }}</dd></div>
                </dl>
                @error('visitDate')<p role="alert" class="rounded-md bg-red-50 p-3 text-red-900">{{ $message }}</p>@enderror
                <div class="flex flex-wrap gap-3">
                    <button type="button" wire:click="back" class="min-h-11 rounded-md border border-slate-500 px-5 font-semibold text-slate-900 focus:outline-none focus:ring-2 focus:ring-teal-700">Kembali</button>
                    <button type="button" wire:click="confirm" class="min-h-11 rounded-md bg-teal-800 px-5 font-semibold text-white hover:bg-teal-900 focus:outline-none focus:ring-2 focus:ring-teal-700">Daftarkan kunjungan</button>
                </div>
            </div>
        @endif
    @endif
</section>
