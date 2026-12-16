<form wire:submit="save" class="space-y-5 rounded-xl border border-slate-300 bg-white p-5 sm:p-7">
    @if ($notice !== '')
        <p role="status" class="rounded-md border border-green-700 bg-green-50 p-3 text-green-950">{{ $notice }}</p>
    @endif
    <div>
        <label for="patient-full-name" class="mb-1 block font-medium text-slate-900">Nama lengkap</label>
        <input id="patient-full-name" type="text" wire:model="form.full_name" autocomplete="name" maxlength="150" required class="min-h-11 w-full rounded-md border border-slate-500 px-3 focus:outline-none focus:ring-2 focus:ring-teal-700">
        @error('form.full_name')<p role="alert" class="mt-1 text-sm text-red-800">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="patient-birth-date" class="mb-1 block font-medium text-slate-900">Tanggal lahir</label>
        <input id="patient-birth-date" type="date" wire:model="form.birth_date" max="{{ now()->toDateString() }}" required class="min-h-11 w-full rounded-md border border-slate-500 px-3 focus:outline-none focus:ring-2 focus:ring-teal-700">
        @error('form.birth_date')<p role="alert" class="mt-1 text-sm text-red-800">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="patient-sex" class="mb-1 block font-medium text-slate-900">Jenis kelamin <span class="font-normal text-slate-700">(opsional)</span></label>
        <select id="patient-sex" wire:model="form.sex" class="min-h-11 w-full rounded-md border border-slate-500 bg-white px-3 focus:outline-none focus:ring-2 focus:ring-teal-700">
            <option value="">Tidak diisi</option>
            @foreach ($this->sexes() as $sex)<option value="{{ $sex->value }}">{{ $sex->label() }}</option>@endforeach
        </select>
        @error('form.sex')<p role="alert" class="mt-1 text-sm text-red-800">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="patient-phone" class="mb-1 block font-medium text-slate-900">Nomor telepon <span class="font-normal text-slate-700">(opsional)</span></label>
        <input id="patient-phone" type="tel" wire:model="form.phone" autocomplete="tel" maxlength="30" inputmode="tel" class="min-h-11 w-full rounded-md border border-slate-500 px-3 focus:outline-none focus:ring-2 focus:ring-teal-700">
        @if ($patientId !== null)
            <p class="mt-1 text-sm text-slate-700">Nomor yang tersimpan tidak ditampilkan. Isi nomor baru untuk mengganti.</p>
            <label for="clear-patient-phone" class="mt-2 flex min-h-11 items-center gap-3 text-sm font-medium text-slate-900">
                <input id="clear-patient-phone" type="checkbox" wire:model="clearPhone" class="size-5 accent-teal-800 focus:ring-2 focus:ring-teal-700">
                Hapus nomor telepon yang tersimpan.
            </label>
        @endif
        @error('form.phone')<p role="alert" class="mt-1 text-sm text-red-800">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="patient-nik" class="mb-1 block font-medium text-slate-900">NIK <span class="font-normal text-slate-700">(opsional, 16 digit)</span></label>
        <input id="patient-nik" type="text" wire:model="form.nik" inputmode="numeric" autocomplete="off" maxlength="16" pattern="[0-9]{16}" class="min-h-11 w-full rounded-md border border-slate-500 px-3 focus:outline-none focus:ring-2 focus:ring-teal-700">
        @if ($patientId !== null)
            <p class="mt-1 text-sm text-slate-700">NIK yang tersimpan tidak ditampilkan. Isi NIK baru untuk mengganti.</p>
            <label for="clear-patient-nik" class="mt-2 flex min-h-11 items-center gap-3 text-sm font-medium text-slate-900">
                <input id="clear-patient-nik" type="checkbox" wire:model="clearNik" class="size-5 accent-teal-800 focus:ring-2 focus:ring-teal-700">
                Hapus NIK yang tersimpan.
            </label>
        @endif
        @error('form.nik')<p role="alert" class="mt-1 text-sm text-red-800">{{ $message }}</p>@enderror
    </div>

    @if ($patientId === null)
        <fieldset class="rounded-md border border-slate-300 bg-slate-50 p-4">
            <legend class="px-1 font-semibold text-slate-950">Pemberitahuan privasi</legend>
            <p class="text-sm leading-6 text-slate-800">Data digunakan untuk pendaftaran dan pengelolaan antrean klinik. Nomor telepon dan NIK disimpan terenkripsi. Sistem tidak menyimpan data pemeriksaan medis.</p>
            <label for="privacy-notice-accepted" class="mt-3 flex min-h-11 items-center gap-3 font-medium text-slate-900">
                <input id="privacy-notice-accepted" type="checkbox" wire:model="privacyNoticeAccepted" class="size-5 accent-teal-800 focus:ring-2 focus:ring-teal-700">
                Saya telah membaca pemberitahuan privasi.
            </label>
            @error('privacyNoticeAccepted')<p role="alert" class="mt-1 text-sm text-red-800">{{ $message }}</p>@enderror
        </fieldset>
    @endif

    <div class="flex flex-wrap gap-3">
        <button type="submit" class="min-h-11 rounded-md bg-teal-800 px-5 font-semibold text-white hover:bg-teal-900 focus:outline-none focus:ring-2 focus:ring-teal-700 focus:ring-offset-2">Simpan data pasien</button>
        <a href="{{ $patientId === null ? route('patients.index') : route('patients.show', $patientId) }}" class="inline-flex min-h-11 items-center rounded-md border border-slate-500 px-5 font-semibold text-slate-900 hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-teal-700">Batal</a>
    </div>
</form>
