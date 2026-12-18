<div wire:poll.30s class="space-y-7 sm:space-y-9">
    <div wire:loading.delay class="fixed right-4 top-20 z-40 flex items-center gap-2 rounded-xl border border-border bg-surface px-4 py-3 text-sm font-semibold shadow-card" role="status" aria-live="polite">
        <span class="size-2 animate-pulse rounded-full bg-primary" aria-hidden="true"></span>
        Memperbarui ringkasan...
    </div>
    <x-ui.page-header eyebrow="Ringkasan layanan" :title="'Selamat datang, '.auth()->user()->name" :description="$summary->dateLabel">
        <x-slot:actions>
            @can('view-queue')<a href="{{ route('queue.index') }}" class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-primary px-4 text-sm font-bold text-primary-foreground hover:brightness-95"><x-icon name="queue" class="size-4" />Buka antrean</a>@endcan
            @can('register-visits')<a href="{{ route('visits.create') }}" class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-border bg-surface px-4 text-sm font-bold text-foreground hover:bg-muted"><x-icon name="plus" class="size-4" />Daftar kunjungan</a>@endcan
        </x-slot:actions>
    </x-ui.page-header>

    <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4" aria-label="Akses cepat">
        @can('view-queue')
            <a data-dashboard-tile="queue" href="{{ route('queue.index') }}" class="ui-card group flex min-h-28 items-center gap-4 p-4">
                <span class="ui-icon-tint flex size-12 shrink-0 items-center justify-center rounded-xl"><x-icon name="queue" class="size-6" /></span>
                <span><span class="block font-bold text-foreground">Antrean layanan</span><span class="mt-1 block text-sm text-muted-foreground">Buka papan antrean.</span></span>
            </a>
        @endcan
        @can('manage-patients')
            <a data-dashboard-tile="patients" href="{{ route('patients.index') }}" class="ui-card group flex min-h-28 items-center gap-4 p-4">
                <span class="ui-icon-tint flex size-12 shrink-0 items-center justify-center rounded-xl"><x-icon name="patients" class="size-6" /></span>
                <span><span class="block font-bold text-foreground">Data pasien</span><span class="mt-1 block text-sm text-muted-foreground">Cari dan kelola data.</span></span>
            </a>
        @endcan
        @can('register-visits')
            <a data-dashboard-tile="visits" href="{{ route('visits.create') }}" class="ui-card group flex min-h-28 items-center gap-4 p-4">
                <span class="ui-icon-tint flex size-12 shrink-0 items-center justify-center rounded-xl"><x-icon name="visits" class="size-6" /></span>
                <span><span class="block font-bold text-foreground">Pendaftaran kunjungan</span><span class="mt-1 block text-sm text-muted-foreground">Catat kunjungan pasien.</span></span>
            </a>
        @endcan
        @can('view-reports')
            <a data-dashboard-tile="reports" href="{{ route('reports.index') }}" class="ui-card group flex min-h-28 items-center gap-4 p-4">
                <span class="ui-icon-tint flex size-12 shrink-0 items-center justify-center rounded-xl"><x-icon name="reports" class="size-6" /></span>
                <span><span class="block font-bold text-foreground">Laporan</span><span class="mt-1 block text-sm text-muted-foreground">Lihat ringkasan harian.</span></span>
            </a>
        @endcan
        @can('manage-master-data')
            <a data-dashboard-tile="master-data" href="{{ route('admin.master-data', ['resource' => 'poli']) }}" class="ui-card group flex min-h-28 items-center gap-4 p-4">
                <span class="ui-icon-tint flex size-12 shrink-0 items-center justify-center rounded-xl"><x-icon name="departments" class="size-6" /></span>
                <span><span class="block font-bold text-foreground">Data master</span><span class="mt-1 block text-sm text-muted-foreground">Atur poli, loket, dan jadwal.</span></span>
            </a>
        @endcan
        @can('manage-users')
            <a data-dashboard-tile="users" href="{{ route('admin.users') }}" class="ui-card group flex min-h-28 items-center gap-4 p-4">
                <span class="ui-icon-tint flex size-12 shrink-0 items-center justify-center rounded-xl"><x-icon name="users" class="size-6" /></span>
                <span><span class="block font-bold text-foreground">Pengguna</span><span class="mt-1 block text-sm text-muted-foreground">Kelola akun dan peran.</span></span>
            </a>
        @endcan
        @can('review-audit-logs')
            <a data-dashboard-tile="audit" href="{{ route('admin.audit') }}" class="ui-card group flex min-h-28 items-center gap-4 p-4">
                <span class="ui-icon-tint flex size-12 shrink-0 items-center justify-center rounded-xl"><x-icon name="audit" class="size-6" /></span>
                <span><span class="block font-bold text-foreground">Riwayat aktivitas</span><span class="mt-1 block text-sm text-muted-foreground">Tinjau catatan audit.</span></span>
            </a>
        @endcan
    </section>

    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Ringkasan hari ini">
        <x-ui.stat-card title="Kunjungan hari ini" :value="number_format($summary->visitCount, 0, ',', '.')" icon="visits" hint="Jumlah pendaftaran dengan tiket." />
        <x-ui.stat-card title="Menunggu" :value="number_format($summary->waitingCount, 0, ',', '.')" icon="clock" hint="Belum dipanggil." tone="warning" />
        <x-ui.stat-card title="Sedang dilayani" :value="number_format($summary->servingCount, 0, ',', '.')" icon="activity" hint="Pasien yang sedang dilayani." tone="success" />
        @can('view-reports')
            <x-ui.stat-card title="Rata-rata waktu tunggu" :value="$summary->averageWaitMinutes === null ? 'Belum tersedia' : number_format($summary->averageWaitMinutes, 1, ',', '.')" icon="chart" hint="Hari berjalan bersifat sementara. Menit; hanya tiket yang dipanggil dan dilayani." />
        @else
            <x-ui.stat-card title="Sudah dipanggil" :value="number_format($summary->calledCount, 0, ',', '.')" icon="audit" hint="Menunggu giliran pelayanan." />
        @endcan
    </section>

    @can('manage-patients')
        <a href="{{ route('patients.index') }}" class="ui-card flex flex-wrap items-center justify-between gap-4 p-5 sm:p-6">
            <div class="flex items-center gap-4"><span class="ui-icon-tint flex size-12 items-center justify-center rounded-xl"><x-icon name="patients" class="size-6" /></span><span><span class="block font-bold text-foreground">Pendaftaran online perlu diperiksa</span><span class="mt-1 block text-sm text-muted-foreground">Periksa identitas saat pasien datang ke loket.</span></span></div>
            <span class="inline-flex min-h-10 items-center gap-2 rounded-xl bg-muted px-3 font-bold text-foreground"><span class="tabular-nums">{{ number_format($summary->unverifiedOnlineCount, 0, ',', '.') }}</span><x-icon name="arrow-right" class="size-4" /></span>
        </a>
    @endcan

    @can('view-reports')
        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Ringkasan laporan harian">
            <x-ui.stat-card title="Tingkat tidak hadir" :value="$summary->noShowRate ?? 'Tidak tersedia'" icon="alert" hint="Hari berjalan bersifat sementara. Tidak hadir dibagi tiket selesai dan tidak hadir." tone="warning" />
            <x-ui.stat-card title="Dibatalkan" :value="number_format($summary->cancelledCount, 0, ',', '.')" icon="close" hint="Dilaporkan terpisah." tone="destructive" />
            <x-ui.stat-card title="Belum selesai" :value="number_format($summary->unfinishedCount, 0, ',', '.')" icon="clock" hint="Menunggu, dipanggil, atau dilayani." />
            <x-ui.stat-card title="Selesai" :value="number_format($summary->doneCount, 0, ',', '.')" icon="check-circle" hint="Tiket layanan selesai." tone="success" />
        </section>
    @endcan

    <section class="grid gap-5 xl:grid-cols-[1.35fr_.9fr]">
        <x-ui.card>
            <div class="flex flex-wrap items-start justify-between gap-3"><div><h2 class="text-lg font-bold text-foreground">Antrean per poli</h2><p class="mt-1 text-sm text-muted-foreground">Jumlah tiket aktif tanpa informasi identitas pasien.</p></div><x-ui.badge status="active" label="Diperbarui otomatis" /></div>
            @if (count($summary->queueByPoli) > 0)
                <div class="mt-5 divide-y divide-border">
                    @foreach ($summary->queueByPoli as $queue)
                        <article class="flex flex-wrap items-center justify-between gap-3 py-4 first:pt-0 last:pb-0"><h3 class="font-semibold text-foreground">{{ $queue['name'] }}</h3><dl class="flex gap-3 text-center text-xs sm:gap-5"><div><dt class="text-muted-foreground">Menunggu</dt><dd class="mt-1 text-base font-bold tabular-nums text-foreground">{{ number_format($queue['waiting'], 0, ',', '.') }}</dd></div><div><dt class="text-muted-foreground">Dipanggil</dt><dd class="mt-1 text-base font-bold tabular-nums text-foreground">{{ number_format($queue['called'], 0, ',', '.') }}</dd></div><div><dt class="text-muted-foreground">Dilayani</dt><dd class="mt-1 text-base font-bold tabular-nums text-foreground">{{ number_format($queue['serving'], 0, ',', '.') }}</dd></div></dl></article>
                    @endforeach
                </div>
            @else
                <x-ui.empty-state icon="departments" title="Belum ada poli aktif" description="Data poli aktif akan muncul di sini." />
            @endif
        </x-ui.card>

        @can('view-reports')
            <x-ui.card>
                <div class="flex items-start justify-between gap-3"><div><h2 class="text-lg font-bold text-foreground">Kunjungan tujuh hari</h2><p class="mt-1 text-sm text-muted-foreground">Jumlah tiket per hari.</p></div><x-icon name="chart" class="size-5 text-primary" /></div>
                @if (array_sum(array_column($summary->week, 'count')) > 0)
                    <div class="mt-5 overflow-x-auto"><svg viewBox="0 0 700 190" role="img" aria-labelledby="week-chart-title week-chart-description" class="min-w-[28rem] w-full"><title id="week-chart-title">Kunjungan tujuh hari terakhir</title><desc id="week-chart-description">Diagram batang jumlah tiket per hari. Tidak ada nama atau identitas pasien.</desc><path d="M28 146H680M28 96H680M28 46H680" fill="none" stroke="currentColor" stroke-opacity=".12" />
                        @foreach ($summary->week as $index => $day)
                            @php($barHeight = $day['count'] === 0 ? 2 : max(5, (int) round($day['count'] / $summary->weekMax * 112)))
                            @php($x = 40 + ($index * 92))
                            <rect x="{{ $x }}" y="{{ 145 - $barHeight }}" width="54" height="{{ $barHeight }}" rx="8" fill="currentColor" class="text-primary" />
                            <text x="{{ $x + 27 }}" y="164" text-anchor="middle" fill="currentColor" font-size="12">{{ $day['label'] }}</text><text x="{{ $x + 27 }}" y="{{ 137 - $barHeight }}" text-anchor="middle" fill="currentColor" font-size="11">{{ $day['count'] }}</text>
                        @endforeach
                    </svg></div>
                    <ul class="sr-only">@foreach ($summary->week as $day)<li>{{ $day['date'] }}: {{ $day['count'] }} tiket</li>@endforeach</ul>
                @else
                    <x-ui.empty-state icon="chart" title="Belum ada data tujuh hari" description="Grafik akan terisi setelah ada kunjungan." />
                @endif
            </x-ui.card>
        @endcan
    </section>

    @can('review-audit-logs')
        <x-ui.card>
            <div class="flex items-center justify-between gap-3"><div><h2 class="text-lg font-bold text-foreground">Aktivitas terbaru</h2><p class="mt-1 text-sm text-muted-foreground">Ringkasan tindakan, tanpa identitas atau metadata.</p></div><a href="{{ route('admin.audit') }}" class="inline-flex min-h-10 items-center gap-2 rounded-lg px-3 text-sm font-bold text-primary hover:bg-muted">Lihat semua <x-icon name="arrow-right" class="size-4" /></a></div>
            @if (count($summary->recentActivity) > 0)
                <ul class="mt-4 divide-y divide-border">@foreach ($summary->recentActivity as $activity)<li class="flex flex-wrap items-center justify-between gap-3 py-3"><span class="font-medium text-foreground">{{ $activity['action'] }}</span><time class="text-sm text-muted-foreground">{{ $activity['createdAt'] }}</time></li>@endforeach</ul>
            @else
                <x-ui.empty-state icon="audit" title="Belum ada aktivitas" description="Aktivitas terbaru akan muncul di sini." />
            @endif
        </x-ui.card>
    @endcan
</div>
