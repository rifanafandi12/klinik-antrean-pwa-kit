<section class="mx-auto max-w-3xl space-y-6" aria-labelledby="judul-detail-pasien">
    <header class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-sm font-semibold uppercase tracking-wide text-teal-800">Data rahasia</p>
            <h1 id="judul-detail-pasien" class="mt-1 text-3xl font-bold text-slate-950">Detail pasien</h1>
            <p class="mt-2 text-slate-700">Pembukaan halaman ini tercatat pada riwayat aktivitas.</p>
        </div>
        <a href="{{ route('patients.index') }}" class="inline-flex min-h-11 items-center rounded-md border border-slate-500 px-4 font-semibold text-slate-900 hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-teal-700">Kembali ke pencarian</a>
    </header>

    @if ($notice !== '')<p role="status" aria-live="polite" class="rounded-md bg-teal-50 p-3 text-teal-950">{{ $notice }}</p>@endif

    <dl class="grid gap-4 rounded-xl border border-slate-300 bg-white p-5 sm:grid-cols-2 sm:p-7">
        <div><dt class="text-sm font-medium text-slate-700">Nomor pasien</dt><dd class="mt-1 font-mono text-slate-950">{{ $patient->patient_number }}</dd></div>
        <div><dt class="text-sm font-medium text-slate-700">Nama lengkap</dt><dd class="mt-1 text-slate-950">{{ $patient->full_name }}</dd></div>
        <div><dt class="text-sm font-medium text-slate-700">Tanggal lahir</dt><dd class="mt-1 text-slate-950">{{ $patient->birth_date->format('d/m/Y') }}</dd></div>
        <div><dt class="text-sm font-medium text-slate-700">Jenis kelamin</dt><dd class="mt-1 text-slate-950">{{ $patient->sex?->label() ?? 'Tidak diisi' }}</dd></div>
        <div><dt class="text-sm font-medium text-slate-700">Nomor telepon</dt><dd class="mt-1 text-slate-950">{{ $patient->phone ?? 'Tidak diisi' }}</dd></div>
        <div><dt class="text-sm font-medium text-slate-700">NIK</dt><dd class="mt-1 text-slate-950">{{ $patient->nik ?? 'Tidak diisi' }}</dd></div>
        <div><dt class="text-sm font-medium text-slate-700">Status identitas</dt><dd class="mt-1 text-slate-950">{{ $patient->verified_at === null ? 'Belum diverifikasi di loket' : 'Terverifikasi' }}</dd></div>
    </dl>

    <div class="flex flex-wrap gap-3">
        @if ($this->canUpdate())
            <a href="{{ route('patients.edit', $patient->id) }}" class="inline-flex min-h-11 items-center rounded-md bg-teal-800 px-5 font-semibold text-white hover:bg-teal-900 focus:outline-none focus:ring-2 focus:ring-teal-700 focus:ring-offset-2">Ubah data</a>
        @endif
        @if ($this->canDelete())
            <button type="button" wire:click="delete" wire:confirm="Hapus data pasien ini secara lunak?" class="min-h-11 rounded-md border border-red-800 px-5 font-semibold text-red-800 hover:bg-red-50 focus:outline-none focus:ring-2 focus:ring-red-700">Hapus data</button>
        @endif
    </div>

    @if ($this->canVerify())
        <section class="rounded-xl border border-amber-700 bg-amber-50 p-5" aria-labelledby="judul-verifikasi">
            <h2 id="judul-verifikasi" class="text-lg font-semibold">Verifikasi di loket</h2>
            <p class="mt-1 text-sm text-slate-800">Cocokkan identitas dengan dokumen pasien sebelum menandai data ini terverifikasi.</p>
            <button type="button" wire:click="verify" class="mt-4 min-h-11 rounded-md bg-teal-800 px-5 font-semibold text-white focus:outline-none focus:ring-2 focus:ring-teal-700 focus:ring-offset-2">Tandai identitas terverifikasi</button>
        </section>
    @endif

    @if ($this->canMerge())
        <section class="rounded-xl border border-slate-300 bg-white p-5" aria-labelledby="judul-gabung">
            <h2 id="judul-gabung" class="text-lg font-semibold">Gabungkan data duplikat</h2>
            <p class="mt-1 text-sm text-slate-700">Pastikan kedua data merujuk pada orang yang sama. Kunjungan akan dipindahkan ke pasien tujuan dan data ini akan diarsipkan.</p>
            <form wire:submit="merge" class="mt-4 flex flex-wrap items-end gap-3">
                <div>
                    <label for="target-patient-number" class="mb-1 block font-medium">Nomor pasien tujuan</label>
                    <input id="target-patient-number" type="text" wire:model="targetPatientNumber" required maxlength="20" class="min-h-11 rounded-md border border-slate-500 px-3 focus:outline-none focus:ring-2 focus:ring-teal-700">
                    @error('targetPatientNumber')<p role="alert" class="mt-1 text-sm text-red-800">{{ $message }}</p>@enderror
                </div>
                <button type="submit" wire:confirm="Pindahkan kunjungan dan arsipkan data duplikat?" class="min-h-11 rounded-md border border-red-800 px-5 font-semibold text-red-900 focus:outline-none focus:ring-2 focus:ring-red-700">Gabungkan pasien</button>
            </form>
        </section>
    @endif
</section>
