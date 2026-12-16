<section class="space-y-6" aria-labelledby="judul-pasien">
    <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-sm font-semibold uppercase tracking-wide text-teal-800">Pendaftaran</p>
            <h1 id="judul-pasien" class="mt-1 text-3xl font-bold text-slate-950">Data pasien</h1>
            <p class="mt-2 text-slate-700">Cari pasien berdasarkan nama, nomor pasien, NIK, atau nomor telepon.</p>
        </div>
        <div class="flex flex-wrap gap-3">
            <a href="{{ route('visits.create') }}" class="inline-flex min-h-11 items-center rounded-md border border-teal-800 px-4 font-semibold text-teal-900 hover:bg-teal-50 focus:outline-none focus:ring-2 focus:ring-teal-700">Daftarkan kunjungan</a>
            <a href="{{ route('patients.create') }}" class="inline-flex min-h-11 items-center rounded-md bg-teal-800 px-4 font-semibold text-white hover:bg-teal-900 focus:outline-none focus:ring-2 focus:ring-teal-700 focus:ring-offset-2">Pasien baru</a>
        </div>
    </header>

    @if ($notice !== '')
        <p role="status" class="rounded-md border border-green-700 bg-green-50 p-3 text-green-950">{{ $notice }}</p>
    @endif

    <form wire:submit="search" class="flex flex-col gap-3 rounded-xl border border-slate-300 bg-white p-5 sm:flex-row sm:items-end">
        <div class="flex-1">
            <label for="patient-search-term" class="mb-1 block font-medium text-slate-900">Kata pencarian</label>
            <input id="patient-search-term" type="search" wire:model="term" autocomplete="off" required class="min-h-11 w-full rounded-md border border-slate-500 px-3 text-slate-950 focus:outline-none focus:ring-2 focus:ring-teal-700">
            @error('term')<p role="alert" class="mt-1 text-sm font-medium text-red-800">{{ $message }}</p>@enderror
        </div>
        <button type="submit" class="min-h-11 rounded-md bg-teal-800 px-5 font-semibold text-white hover:bg-teal-900 focus:outline-none focus:ring-2 focus:ring-teal-700 focus:ring-offset-2">Cari pasien</button>
    </form>

    @if ($results !== [])
        <div class="overflow-x-auto rounded-xl border border-slate-300 bg-white shadow-sm">
            <table class="min-w-full divide-y divide-slate-300 text-left text-sm">
                <caption class="sr-only">Hasil pencarian pasien dengan nomor identitas tersamarkan</caption>
                <thead class="bg-slate-100"><tr>
                    <th scope="col" class="px-4 py-3">Nomor pasien</th>
                    <th scope="col" class="px-4 py-3">Nama</th>
                    <th scope="col" class="px-4 py-3">Telepon</th>
                    <th scope="col" class="px-4 py-3">NIK</th>
                    <th scope="col" class="px-4 py-3">Tindakan</th>
                </tr></thead>
                <tbody class="divide-y divide-slate-200">
                    @foreach ($results as $result)
                        <tr>
                            <td class="whitespace-nowrap px-4 py-3 font-mono">{{ $result['patient_number'] }}</td>
                            <td class="px-4 py-3">{{ $result['full_name'] }}</td>
                            <td class="whitespace-nowrap px-4 py-3">{{ $result['phone'] }}</td>
                            <td class="whitespace-nowrap px-4 py-3">{{ $result['nik'] }}</td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap gap-3">
                                    <a class="font-semibold text-teal-900 underline underline-offset-2 focus:outline-2 focus:outline-offset-2 focus:outline-teal-700" href="{{ route('patients.show', $result['id']) }}">Lihat detail</a>
                                    <a class="font-semibold text-teal-900 underline underline-offset-2 focus:outline-2 focus:outline-offset-2 focus:outline-teal-700" href="{{ route('patients.edit', $result['id']) }}">Ubah</a>
                                    @if ($result['can_delete'])
                                        <button type="button" wire:click="deletePatient({{ $result['id'] }})" wire:confirm="Hapus data pasien ini secara lunak?" class="font-semibold text-red-800 underline underline-offset-2 focus:outline-2 focus:outline-offset-2 focus:outline-red-700">Hapus</button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @elseif (mb_strlen(trim($term)) >= 2)
        <p class="rounded-xl border border-slate-300 bg-white p-6 text-slate-700">Pasien tidak ditemukan.</p>
    @endif
</section>
