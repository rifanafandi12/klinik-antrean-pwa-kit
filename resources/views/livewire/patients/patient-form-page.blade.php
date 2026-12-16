<section class="mx-auto max-w-3xl space-y-6" aria-labelledby="judul-form-pasien">
    <header>
        <p class="text-sm font-semibold uppercase tracking-wide text-teal-800">Pendaftaran</p>
        <h1 id="judul-form-pasien" class="mt-1 text-3xl font-bold text-slate-950">Pasien baru</h1>
        <p class="mt-2 text-slate-700">Isi data minimum yang diperlukan untuk pendaftaran.</p>
    </header>
    <livewire:patients.patient-form :patient-id="$patientId" />
</section>
