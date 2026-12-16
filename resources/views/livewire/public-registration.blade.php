<section class="mx-auto max-w-2xl space-y-6" aria-labelledby="judul-pendaftaran">
    <header class="space-y-2">
        <p class="text-sm font-semibold uppercase tracking-wide text-teal-900">Pendaftaran mandiri</p>
        <h1 id="judul-pendaftaran" class="text-3xl font-bold tracking-tight">Daftar kunjungan hari ini</h1>
        <p class="text-slate-700">Isi data seperlunya. Pendaftaran online hanya tersedia sebelum batas waktu dan selama kuota poli masih ada.</p>
    </header>

    @if ($notice !== '')
        <div role="status" aria-live="polite" class="rounded-md border border-teal-800 bg-teal-50 p-4 text-teal-950">
            <p>{{ $notice }}</p>
            @if ($ticketUrl !== null)
                <a href="{{ $ticketUrl }}" class="mt-3 inline-flex min-h-11 items-center rounded-md bg-teal-800 px-4 font-semibold text-white underline underline-offset-2 focus:outline-none focus:ring-2 focus:ring-teal-700 focus:ring-offset-2">Buka tiket antrean</a>
            @endif
        </div>
    @endif

    <form wire:submit="submit" class="grid gap-5 rounded-xl border border-slate-300 bg-white p-5 shadow-sm sm:grid-cols-2 sm:p-7">
        <div class="sm:col-span-2">
            <label for="full-name" class="mb-1 block font-semibold">Nama lengkap</label>
            <input id="full-name" type="text" autocomplete="name" maxlength="150" wire:model="form.full_name" required aria-invalid="@error('form.full_name') true @else false @enderror" class="min-h-11 w-full rounded-md border border-slate-500 px-3 focus:outline-none focus:ring-2 focus:ring-teal-700">
            @error('form.full_name')<p role="alert" class="mt-1 text-sm text-red-800">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="birth-date" class="mb-1 block font-semibold">Tanggal lahir</label>
            <input id="birth-date" type="date" autocomplete="bday" max="{{ now('Asia/Jakarta')->toDateString() }}" wire:model="form.birth_date" required class="min-h-11 w-full rounded-md border border-slate-500 px-3 focus:outline-none focus:ring-2 focus:ring-teal-700">
            @error('form.birth_date')<p role="alert" class="mt-1 text-sm text-red-800">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="sex" class="mb-1 block font-semibold">Jenis kelamin <span class="font-normal text-slate-700">(opsional)</span></label>
            <select id="sex" wire:model="form.sex" class="min-h-11 w-full rounded-md border border-slate-500 bg-white px-3 focus:outline-none focus:ring-2 focus:ring-teal-700">
                <option value="">Tidak diisi</option>
                @foreach ($sexOptions as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
            </select>
        </div>
        <div>
            <label for="phone" class="mb-1 block font-semibold">Nomor telepon</label>
            <input id="phone" type="tel" autocomplete="tel" inputmode="tel" maxlength="30" wire:model="form.phone" required class="min-h-11 w-full rounded-md border border-slate-500 px-3 focus:outline-none focus:ring-2 focus:ring-teal-700">
            @error('form.phone')<p role="alert" class="mt-1 text-sm text-red-800">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="nik" class="mb-1 block font-semibold">NIK <span class="font-normal text-slate-700">(opsional)</span></label>
            <input id="nik" type="text" inputmode="numeric" autocomplete="off" maxlength="16" wire:model="form.nik" aria-describedby="nik-hint" class="min-h-11 w-full rounded-md border border-slate-500 px-3 focus:outline-none focus:ring-2 focus:ring-teal-700">
            <p id="nik-hint" class="mt-1 text-sm text-slate-700">Masukkan 16 digit jika diperlukan untuk pencocokan di loket.</p>
            @error('form.nik')<p role="alert" class="mt-1 text-sm text-red-800">{{ $message }}</p>@enderror
        </div>
        <div class="sm:col-span-2">
            <label for="poli" class="mb-1 block font-semibold">Poli tujuan</label>
            <select id="poli" wire:model="form.poli_id" required class="min-h-11 w-full rounded-md border border-slate-500 bg-white px-3 focus:outline-none focus:ring-2 focus:ring-teal-700">
                <option value="">Pilih poli</option>
                @foreach ($polis as $poli)<option value="{{ $poli->id }}">{{ $poli->name }}</option>@endforeach
            </select>
            @error('form.poli_id')<p role="alert" class="mt-1 text-sm text-red-800">{{ $message }}</p>@enderror
        </div>
        <div class="absolute left-[-10000px] top-auto h-px w-px overflow-hidden" aria-hidden="true">
            <label for="website">Jangan isi kolom ini</label>
            <input id="website" type="text" tabindex="-1" autocomplete="off" wire:model="website">
        </div>
        <div class="sm:col-span-2">
            <p class="rounded-md bg-slate-100 p-4 text-sm leading-6 text-slate-800">Pemberitahuan privasi: data ini dipakai untuk membuat nomor antrean dan membantu petugas memeriksa identitas di loket. Nomor telepon dan NIK disimpan terenkripsi. Data tidak berisi catatan medis.</p>
            <label for="privacy-consent" class="mt-4 flex min-h-11 items-start gap-3 font-medium">
                <input id="privacy-consent" type="checkbox" wire:model="privacyNoticeAccepted" required class="mt-1 size-5 rounded border-slate-500 text-teal-800 focus:ring-2 focus:ring-teal-700">
                <span>Saya telah membaca pemberitahuan privasi dan setuju data dipakai untuk pendaftaran kunjungan.</span>
            </label>
            @error('privacyNoticeAccepted')<p role="alert" class="mt-1 text-sm text-red-800">{{ $message }}</p>@enderror
        </div>
        @error('registration')<p role="alert" class="sm:col-span-2 rounded-md bg-red-50 p-3 text-red-900">{{ $message }}</p>@enderror
        <div class="sm:col-span-2">
            <button type="submit" class="min-h-12 rounded-md bg-teal-800 px-6 font-semibold text-white hover:bg-teal-900 focus:outline-none focus:ring-2 focus:ring-teal-700 focus:ring-offset-2">Daftar dan ambil nomor antrean</button>
        </div>
    </form>
</section>
