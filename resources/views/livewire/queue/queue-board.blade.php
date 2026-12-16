<section wire:poll.5s.visible aria-labelledby="judul-antrean">
    <div class="mb-6">
        <h1 id="judul-antrean" class="text-2xl font-bold text-slate-950">Antrean layanan</h1>
        <p class="mt-2 max-w-3xl text-sm text-slate-700">Daftar ini hanya menampilkan kode antrean dan informasi layanan, tanpa identitas pasien.</p>
    </div>

    <div class="mb-6 grid gap-4 rounded-lg border border-slate-300 bg-white p-4 sm:grid-cols-3">
        <div>
            <label for="poli-antrean" class="mb-1 block text-sm font-semibold text-slate-900">Poli</label>
            <select id="poli-antrean" wire:model.live="poliId" class="min-h-11 w-full rounded-md border-slate-400 text-slate-950 focus:border-teal-700 focus:ring-teal-700">
                @foreach ($polis as $id => $name)
                    <option value="{{ $id }}">{{ $name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="tanggal-antrean" class="mb-1 block text-sm font-semibold text-slate-900">Tanggal antrean</label>
            <input id="tanggal-antrean" type="date" wire:model.live="queueDate" class="min-h-11 w-full rounded-md border-slate-400 text-slate-950 focus:border-teal-700 focus:ring-teal-700">
        </div>
        @can('call-queue')
            <div>
                <label for="loket-antrean" class="mb-1 block text-sm font-semibold text-slate-900">Loket pemanggilan</label>
                <select id="loket-antrean" wire:model.live="counterId" class="min-h-11 w-full rounded-md border-slate-400 text-slate-950 focus:border-teal-700 focus:ring-teal-700">
                    @foreach ($counters as $id => $name)
                        <option value="{{ $id }}">{{ $name }}</option>
                    @endforeach
                </select>
            </div>
        @endcan
    </div>

    @error('queue')
        <p role="alert" class="mb-4 rounded-md border border-red-700 bg-red-50 p-3 font-medium text-red-900">{{ $message }}</p>
    @enderror

    <div class="overflow-x-auto rounded-lg border border-slate-300 bg-white">
        <table class="min-w-full divide-y divide-slate-300 text-left text-sm">
            <caption class="sr-only">Daftar antrean per poli dan tanggal yang dipilih</caption>
            <thead class="bg-slate-100 text-slate-900">
                <tr>
                    <th scope="col" class="px-4 py-3 font-semibold">Nomor</th>
                    <th scope="col" class="px-4 py-3 font-semibold">Status</th>
                    <th scope="col" class="px-4 py-3 font-semibold">Loket</th>
                    <th scope="col" class="px-4 py-3 font-semibold">Waktu panggilan pertama</th>
                    <th scope="col" class="px-4 py-3 font-semibold">Tindakan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @forelse ($tickets as $ticket)
                    <tr wire:key="ticket-{{ $ticket->id }}">
                        <td class="whitespace-nowrap px-4 py-3 font-bold text-slate-950">{{ $ticket->code }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-slate-800">{{ $ticket->status->label() }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-slate-800">{{ $ticket->counter?->name ?? 'Belum ditentukan' }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-slate-800">
                            {{ $ticket->called_at?->timezone('Asia/Jakarta')->format('H:i') ?? 'Belum dipanggil' }} WIB
                        </td>
                        <td class="whitespace-nowrap px-4 py-3">
                            <div class="flex flex-wrap gap-2">
                                @if ($ticket->status === \App\Enums\TicketStatus::Waiting)
                                    @can('call', $ticket)
                                        <button type="button" wire:click="callTicket({{ $ticket->id }})" class="min-h-11 rounded-md bg-teal-800 px-3 font-semibold text-white hover:bg-teal-900 focus:outline-2 focus:outline-offset-2 focus:outline-teal-800">Panggil</button>
                                    @endcan
                                    @can('cancel', $ticket)
                                        <button type="button" wire:click="cancelTicket({{ $ticket->id }})" class="min-h-11 rounded-md border border-red-800 px-3 font-semibold text-red-900 hover:bg-red-50 focus:outline-2 focus:outline-offset-2 focus:outline-red-800">Batalkan</button>
                                    @endcan
                                @elseif ($ticket->status === \App\Enums\TicketStatus::Called)
                                    @can('recall', $ticket)
                                        <button type="button" wire:click="recallTicket({{ $ticket->id }})" class="min-h-11 rounded-md bg-teal-800 px-3 font-semibold text-white hover:bg-teal-900 focus:outline-2 focus:outline-offset-2 focus:outline-teal-800">Panggil ulang</button>
                                    @endcan
                                    @can('startServing', $ticket)
                                        <button type="button" wire:click="startServing({{ $ticket->id }})" class="min-h-11 rounded-md bg-teal-800 px-3 font-semibold text-white hover:bg-teal-900 focus:outline-2 focus:outline-offset-2 focus:outline-teal-800">Mulai pelayanan</button>
                                    @endcan
                                    @can('cancel', $ticket)
                                        <button type="button" wire:click="cancelTicket({{ $ticket->id }})" class="min-h-11 rounded-md border border-red-800 px-3 font-semibold text-red-900 hover:bg-red-50 focus:outline-2 focus:outline-offset-2 focus:outline-red-800">Batalkan</button>
                                    @endcan
                                @elseif ($ticket->status === \App\Enums\TicketStatus::Serving)
                                    @can('finish', $ticket)
                                        <button type="button" wire:click="finishTicket({{ $ticket->id }})" class="min-h-11 rounded-md bg-teal-800 px-3 font-semibold text-white hover:bg-teal-900 focus:outline-2 focus:outline-offset-2 focus:outline-teal-800">Selesaikan pelayanan</button>
                                    @endcan
                                @elseif ($ticket->status === \App\Enums\TicketStatus::NoShow)
                                    @can('restore', $ticket)
                                        <button type="button" wire:click="restoreTicket({{ $ticket->id }})" class="min-h-11 rounded-md bg-teal-800 px-3 font-semibold text-white hover:bg-teal-900 focus:outline-2 focus:outline-offset-2 focus:outline-teal-800">Pulihkan tidak hadir</button>
                                    @endcan
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-slate-700">Belum ada tiket antrean untuk poli dan tanggal ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <p class="mt-3 text-sm text-slate-700" aria-live="polite">Daftar diperbarui otomatis setiap lima detik.</p>
</section>
