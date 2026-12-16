<section class="space-y-6" aria-labelledby="judul-laporan">
    <header>
        <p class="text-sm font-semibold uppercase tracking-wide text-teal-800">Laporan agregat</p>
        <h1 id="judul-laporan" class="mt-1 text-3xl font-bold text-slate-950">Laporan waktu tunggu</h1>
        <p class="mt-2 text-slate-700">Waktu tunggu dihitung dari pendaftaran hingga panggilan pertama, hanya untuk tiket yang mencapai tahap pelayanan.</p>
    </header>

    <form wire:submit="updateRange" class="flex flex-wrap items-end gap-4 rounded-xl border border-slate-300 bg-white p-5">
        <div>
            <label for="report-from" class="mb-1 block font-semibold">Tanggal awal</label>
            <input id="report-from" type="date" wire:model="from" required class="min-h-11 rounded-md border border-slate-500 px-3 focus:outline-none focus:ring-2 focus:ring-teal-700">
            @error('from')<p role="alert" class="mt-1 text-sm text-red-800">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="report-to" class="mb-1 block font-semibold">Tanggal akhir</label>
            <input id="report-to" type="date" wire:model="to" required class="min-h-11 rounded-md border border-slate-500 px-3 focus:outline-none focus:ring-2 focus:ring-teal-700">
            @error('to')<p role="alert" class="mt-1 text-sm text-red-800">{{ $message }}</p>@enderror
        </div>
        <button type="submit" class="min-h-11 rounded-md bg-teal-800 px-5 font-semibold text-white focus:outline-none focus:ring-2 focus:ring-teal-700 focus:ring-offset-2">Tampilkan laporan</button>
        <a href="{{ route('reports.export', ['from' => $from, 'to' => $to]) }}" class="inline-flex min-h-11 items-center rounded-md border border-teal-800 px-5 font-semibold text-teal-950 underline underline-offset-2 focus:outline-none focus:ring-2 focus:ring-teal-700">Unduh CSV</a>
    </form>

    <div class="overflow-x-auto rounded-xl border border-slate-300 bg-white">
        <table class="min-w-full divide-y divide-slate-300 text-left text-sm">
            <caption class="sr-only">Laporan antrean per poli dan hari</caption>
            <thead class="bg-slate-100 text-slate-950">
                <tr>
                    <th scope="col" class="px-4 py-3 font-semibold">Tanggal</th>
                    <th scope="col" class="px-4 py-3 font-semibold">Poli</th>
                    <th scope="col" class="px-4 py-3 font-semibold">Kunjungan</th>
                    <th scope="col" class="px-4 py-3 font-semibold">Selesai</th>
                    <th scope="col" class="px-4 py-3 font-semibold">Rata-rata tunggu</th>
                    <th scope="col" class="px-4 py-3 font-semibold">Tidak hadir</th>
                    <th scope="col" class="px-4 py-3 font-semibold">Dibatalkan</th>
                    <th scope="col" class="px-4 py-3 font-semibold">Belum selesai</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @forelse ($rows as $row)
                    <tr>
                        <td class="px-4 py-3">{{ $row->date }}@if ($row->isProvisional()) <span class="font-semibold text-amber-900">(sementara)</span>@endif</td>
                        <td class="px-4 py-3">{{ $row->poliName }}</td>
                        <td class="px-4 py-3">{{ $row->visitCount }}</td>
                        <td class="px-4 py-3">{{ $row->doneCount }}</td>
                        <td class="px-4 py-3">{{ $row->averageWaitSeconds === null ? 'Tidak tersedia' : number_format($row->averageWaitSeconds / 60, 1, ',', '.').' menit' }}</td>
                        <td class="px-4 py-3">{{ $row->noShowCount }} ({{ $row->noShowRate() === null ? 'Tidak tersedia' : number_format($row->noShowRate(), 1, ',', '.').'%' }})</td>
                        <td class="px-4 py-3">{{ $row->cancelledCount }}</td>
                        <td class="px-4 py-3">{{ $row->unfinishedCount }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-4 py-8 text-center text-slate-700">Belum ada data pada rentang tanggal ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <p class="text-sm text-slate-700">Tingkat tidak hadir dihitung dari jumlah no-show dibagi jumlah tiket selesai dan no-show. Tiket dibatalkan dan belum selesai tidak masuk pembilang atau penyebut. Hari ini ditandai sementara sampai layanan ditutup. Rentang laporan dibatasi maksimal 92 hari.</p>
</section>
