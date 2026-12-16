<section class="mx-auto max-w-3xl space-y-6" aria-labelledby="judul-form-pasien">
    <header>
        <p class="text-sm font-semibold uppercase tracking-wide text-teal-800">Data rahasia</p>
        <h1 id="judul-form-pasien" class="mt-1 text-3xl font-bold text-slate-950">Ubah data pasien</h1>
        <p class="mt-2 text-slate-700">Pembukaan data pasien tercatat pada riwayat aktivitas.</p>
    </header>
    <livewire:patients.patient-form :patient-id="$patientId" />
</section>
