<!doctype html>
<html lang="id" data-theme="system">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#345f9e">
        <meta name="color-scheme" content="light dark">
        <link rel="manifest" href="/manifest.webmanifest">
        <link rel="apple-touch-icon" href="/icons/icon-192.png">
        <title>{{ $title ?? 'Ruang kerja' }} - {{ config('app.name', 'Sistem Antrean Klinik') }}</title>
        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @endif
        @livewireStyles
    </head>
    <body class="min-h-screen bg-background font-sans text-foreground antialiased">
        <a href="#konten" class="sr-only fixed left-4 top-4 z-50 rounded-lg bg-surface px-4 py-3 font-semibold text-foreground shadow-card focus:not-sr-only focus:outline-none focus:ring-2 focus:ring-ring">Lewati ke konten utama</a>
        @auth
            <div data-app-shell data-sidebar-collapsed="false" class="min-h-screen md:flex">
                <aside id="navigasi-samping" class="app-sidebar fixed inset-y-0 left-0 z-30 hidden shrink-0 border-r border-border bg-surface md:flex md:flex-col" aria-label="Navigasi petugas">
                    <a href="{{ route('home') }}" aria-label="Ringkasan sistem antrean klinik" class="flex min-h-20 items-center gap-3 border-b border-border px-5 text-foreground focus-visible:outline-offset-[-4px]">
                        <span class="ui-icon-tint flex size-10 shrink-0 items-center justify-center rounded-xl"><x-icon name="sparkles" class="size-5" /></span>
                        <span class="sidebar-brand-label min-w-0"><span class="block text-sm font-bold">Klinik Pratama</span><span class="mt-0.5 block text-xs text-muted-foreground">Sistem antrean</span></span>
                    </a>
                    <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-5" aria-label="Menu utama">
                        <p class="sidebar-label px-3 pb-2 text-xs font-bold uppercase tracking-[0.14em] text-muted-foreground">Ruang kerja</p>
                        <a href="{{ route('home') }}" @class(['sidebar-link flex min-h-11 items-center gap-3 rounded-xl px-3 text-sm font-semibold text-foreground hover:bg-muted', 'bg-muted text-primary' => request()->routeIs('home')]) @if(request()->routeIs('home')) aria-current="page" @endif><x-icon name="home" /><span class="sidebar-label">Ringkasan</span></a>
                        @can('view-queue')<a href="{{ route('queue.index') }}" @class(['sidebar-link flex min-h-11 items-center gap-3 rounded-xl px-3 text-sm font-semibold text-foreground hover:bg-muted', 'bg-muted text-primary' => request()->is('antrean')]) @if(request()->is('antrean')) aria-current="page" @endif><x-icon name="queue" /><span class="sidebar-label">Antrean layanan</span></a>@endcan
                        @can('manage-patients')<a href="{{ route('patients.index') }}" @class(['sidebar-link flex min-h-11 items-center gap-3 rounded-xl px-3 text-sm font-semibold text-foreground hover:bg-muted', 'bg-muted text-primary' => request()->is('pasien*')]) @if(request()->is('pasien*')) aria-current="page" @endif><x-icon name="patients" /><span class="sidebar-label">Pasien</span></a>@endcan
                        @can('register-visits')<a href="{{ route('visits.create') }}" @class(['sidebar-link flex min-h-11 items-center gap-3 rounded-xl px-3 text-sm font-semibold text-foreground hover:bg-muted', 'bg-muted text-primary' => request()->routeIs('visits.*')]) @if(request()->routeIs('visits.*')) aria-current="page" @endif><x-icon name="visits" /><span class="sidebar-label">Pendaftaran kunjungan</span></a>@endcan
                        @can('view-reports')<a href="{{ route('reports.index') }}" @class(['sidebar-link flex min-h-11 items-center gap-3 rounded-xl px-3 text-sm font-semibold text-foreground hover:bg-muted', 'bg-muted text-primary' => request()->is('laporan*')]) @if(request()->is('laporan*')) aria-current="page" @endif><x-icon name="reports" /><span class="sidebar-label">Laporan</span></a>@endcan
                        @can('manage-master-data')
                            <p class="sidebar-label px-3 pb-2 pt-6 text-xs font-bold uppercase tracking-[0.14em] text-muted-foreground">Administrasi</p>
                            <a href="{{ route('admin.master-data', ['resource' => 'poli']) }}" @class(['sidebar-link flex min-h-11 items-center gap-3 rounded-xl px-3 text-sm font-semibold text-foreground hover:bg-muted', 'bg-muted text-primary' => request()->routeIs('admin.master-data') && request()->route('resource') === 'poli']) @if(request()->routeIs('admin.master-data') && request()->route('resource') === 'poli') aria-current="page" @endif><x-icon name="departments" /><span class="sidebar-label">Data poli</span></a>
                            <a href="{{ route('admin.master-data', ['resource' => 'loket']) }}" @class(['sidebar-link flex min-h-11 items-center gap-3 rounded-xl px-3 text-sm font-semibold text-foreground hover:bg-muted', 'bg-muted text-primary' => request()->routeIs('admin.master-data') && request()->route('resource') === 'loket']) @if(request()->routeIs('admin.master-data') && request()->route('resource') === 'loket') aria-current="page" @endif><x-icon name="counters" /><span class="sidebar-label">Data loket</span></a>
                            <a href="{{ route('admin.master-data', ['resource' => 'dokter']) }}" @class(['sidebar-link flex min-h-11 items-center gap-3 rounded-xl px-3 text-sm font-semibold text-foreground hover:bg-muted', 'bg-muted text-primary' => request()->routeIs('admin.master-data') && request()->route('resource') === 'dokter']) @if(request()->routeIs('admin.master-data') && request()->route('resource') === 'dokter') aria-current="page" @endif><x-icon name="doctors" /><span class="sidebar-label">Data dokter</span></a>
                            <a href="{{ route('admin.master-data', ['resource' => 'jadwal-dokter']) }}" @class(['sidebar-link flex min-h-11 items-center gap-3 rounded-xl px-3 text-sm font-semibold text-foreground hover:bg-muted', 'bg-muted text-primary' => request()->routeIs('admin.master-data') && request()->route('resource') === 'jadwal-dokter']) @if(request()->routeIs('admin.master-data') && request()->route('resource') === 'jadwal-dokter') aria-current="page" @endif><x-icon name="schedules" /><span class="sidebar-label">Jadwal dokter</span></a>
                            <a href="{{ route('admin.master-data', ['resource' => 'pengaturan']) }}" @class(['sidebar-link flex min-h-11 items-center gap-3 rounded-xl px-3 text-sm font-semibold text-foreground hover:bg-muted', 'bg-muted text-primary' => request()->routeIs('admin.master-data') && request()->route('resource') === 'pengaturan']) @if(request()->routeIs('admin.master-data') && request()->route('resource') === 'pengaturan') aria-current="page" @endif><x-icon name="settings" /><span class="sidebar-label">Pengaturan</span></a>
                        @endcan
                        @can('manage-users')<a href="{{ route('admin.users') }}" @class(['sidebar-link flex min-h-11 items-center gap-3 rounded-xl px-3 text-sm font-semibold text-foreground hover:bg-muted', 'bg-muted text-primary' => request()->routeIs('admin.users')]) @if(request()->routeIs('admin.users')) aria-current="page" @endif><x-icon name="users" /><span class="sidebar-label">Pengguna</span></a>@endcan
                        @can('review-audit-logs')<a href="{{ route('admin.audit') }}" @class(['sidebar-link flex min-h-11 items-center gap-3 rounded-xl px-3 text-sm font-semibold text-foreground hover:bg-muted', 'bg-muted text-primary' => request()->routeIs('admin.audit')]) @if(request()->routeIs('admin.audit')) aria-current="page" @endif><x-icon name="audit" /><span class="sidebar-label">Riwayat aktivitas</span></a>@endcan
                    </nav>
                    <div class="border-t border-border p-3"><button type="button" data-sidebar-toggle aria-controls="navigasi-samping" aria-expanded="true" class="sidebar-link flex min-h-11 w-full items-center gap-3 rounded-xl px-3 text-sm font-semibold text-muted-foreground hover:bg-muted hover:text-foreground" aria-label="Ciutkan atau lebarkan menu samping"><x-icon name="collapse" /><span class="sidebar-label">Ciutkan menu</span></button></div>
                </aside>

                <div class="min-h-screen min-w-0 flex-1 md:ml-[17rem]" data-main-content>
                    <header class="sticky top-0 z-20 border-b border-border bg-surface/95 backdrop-blur">
                        <div class="flex min-h-16 items-center justify-between gap-3 px-4 sm:px-6 lg:px-8">
                            @php($currentPageTitle = match (true) {
                                request()->routeIs('home') => 'Ringkasan layanan',
                                request()->routeIs('queue.index') => 'Antrean layanan',
                                request()->routeIs('patients.*') => 'Pasien',
                                request()->routeIs('visits.*') => 'Pendaftaran kunjungan',
                                request()->routeIs('reports.*') => 'Laporan',
                                request()->routeIs('admin.master-data') => match (request()->route('resource')) {
                                    'poli' => 'Data poli',
                                    'loket' => 'Data loket',
                                    'dokter' => 'Data dokter',
                                    'jadwal-dokter' => 'Jadwal dokter',
                                    'pengaturan' => 'Pengaturan',
                                    default => 'Data master',
                                },
                                request()->routeIs('admin.users') => 'Pengguna',
                                request()->routeIs('admin.audit') => 'Riwayat aktivitas',
                                request()->routeIs('account.password') => 'Ubah kata sandi',
                                default => 'Ruang kerja',
                            })
                            <div class="min-w-0"><p class="truncate text-xs font-semibold uppercase tracking-[0.13em] text-muted-foreground">{{ $currentPageTitle }}</p><p class="truncate text-sm font-bold text-foreground">{{ auth()->user()->name }}</p></div>
                            <div class="flex shrink-0 items-center gap-2">
                                <button type="button" data-dialog-open="command-dialog" class="hidden min-h-10 items-center gap-2 rounded-xl border border-border bg-background px-3 text-sm text-muted-foreground hover:bg-muted focus-visible:outline-offset-2 sm:inline-flex" aria-label="Cari menu, pintasan Ctrl K"><x-icon name="search" class="size-4" /><span>Cari menu</span><kbd class="rounded border border-border px-1.5 py-0.5 text-[10px]">Ctrl K</kbd></button>
                                <label for="theme-select" class="sr-only">Tema tampilan</label>
                                <select id="theme-select" data-theme-select class="min-h-10 rounded-xl border border-border bg-surface px-2 text-sm text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"><option value="system">Sesuai perangkat</option><option value="light">Terang</option><option value="dark">Gelap</option></select>
                                <div data-user-menu class="hidden md:block">
                                    <x-ui.dropdown label="Akun">
                                        <div class="border-b border-border px-3 py-2">
                                            <p class="truncate text-sm font-bold text-foreground">{{ auth()->user()->name }}</p>
                                            <p class="mt-2"><x-ui.badge status="active" :label="auth()->user()->role->label()" /></p>
                                        </div>
                                        @can('change-own-password', auth()->user())<a href="{{ route('account.password') }}" class="flex min-h-11 items-center gap-2 rounded-lg px-3 text-sm font-semibold hover:bg-muted"><x-icon name="password" class="size-4" />Ubah kata sandi</a>@endcan
                                        <form method="post" action="{{ route('logout') }}" class="mt-1 border-t border-border pt-1">@csrf<button type="submit" class="flex min-h-11 w-full items-center gap-2 rounded-lg px-3 text-left text-sm font-semibold text-destructive hover:bg-muted"><x-icon name="logout" class="size-4" />Keluar</button></form>
                                    </x-ui.dropdown>
                                </div>
                            </div>
                        </div>
                    </header>
                    <main id="konten" class="mx-auto w-full max-w-[96rem] px-4 pb-28 pt-6 sm:px-6 sm:pt-8 md:pb-8 lg:px-8">{{ $slot }}</main>
                </div>

                <nav class="fixed inset-x-0 bottom-0 z-30 border-t border-border bg-surface/95 px-2 pb-[max(.5rem,env(safe-area-inset-bottom))] pt-2 backdrop-blur md:hidden" aria-label="Navigasi cepat">
                    <div class="mx-auto grid max-w-xl grid-cols-[repeat(auto-fit,minmax(4.2rem,1fr))] gap-1">
                        <a href="{{ route('home') }}" @class(['flex min-h-14 flex-col items-center justify-center gap-1 rounded-xl text-xs font-semibold', 'bg-muted text-primary' => request()->routeIs('home'), 'text-muted-foreground' => ! request()->routeIs('home')]) @if(request()->routeIs('home')) aria-current="page" @endif><x-icon name="home" class="size-5" /><span>Beranda</span></a>
                        @can('manage-users')
                            <a href="{{ route('queue.index') }}" @class(['flex min-h-14 flex-col items-center justify-center gap-1 rounded-xl text-xs font-semibold text-muted-foreground', 'bg-muted text-primary' => request()->is('antrean')]) @if(request()->is('antrean')) aria-current="page" @endif><x-icon name="queue" class="size-5" /><span>Antrean</span></a>
                            <a href="{{ route('patients.index') }}" @class(['flex min-h-14 flex-col items-center justify-center gap-1 rounded-xl text-xs font-semibold text-muted-foreground', 'bg-muted text-primary' => request()->is('pasien*')]) @if(request()->is('pasien*')) aria-current="page" @endif><x-icon name="patients" class="size-5" /><span>Pasien</span></a>
                        @elseif (auth()->user()->can('manage-patients'))
                            <a href="{{ route('patients.index') }}" @class(['flex min-h-14 flex-col items-center justify-center gap-1 rounded-xl text-xs font-semibold text-muted-foreground', 'bg-muted text-primary' => request()->is('pasien*')]) @if(request()->is('pasien*')) aria-current="page" @endif><x-icon name="patients" class="size-5" /><span>Pasien</span></a>
                            <a href="{{ route('queue.index') }}" @class(['flex min-h-14 flex-col items-center justify-center gap-1 rounded-xl text-xs font-semibold text-muted-foreground', 'bg-muted text-primary' => request()->is('antrean')]) @if(request()->is('antrean')) aria-current="page" @endif><x-icon name="queue" class="size-5" /><span>Antrean</span></a>
                        @elseif (auth()->user()->can('view-reports'))
                            <a href="{{ route('reports.index') }}" @class(['flex min-h-14 flex-col items-center justify-center gap-1 rounded-xl text-xs font-semibold text-muted-foreground', 'bg-muted text-primary' => request()->is('laporan*')]) @if(request()->is('laporan*')) aria-current="page" @endif><x-icon name="reports" class="size-5" /><span>Laporan</span></a>
                        @else
                            <a href="{{ route('queue.index') }}" @class(['flex min-h-14 flex-col items-center justify-center gap-1 rounded-xl text-xs font-semibold text-muted-foreground', 'bg-muted text-primary' => request()->is('antrean')]) @if(request()->is('antrean')) aria-current="page" @endif><x-icon name="queue" class="size-5" /><span>Antrean</span></a>
                        @endcan
                        <button type="button" data-dialog-open="mobile-menu-dialog" class="flex min-h-14 flex-col items-center justify-center gap-1 rounded-xl text-xs font-semibold text-muted-foreground hover:bg-muted"><x-icon name="menu" class="size-5" /><span>Menu</span></button>
                    </div>
                </nav>
                <x-ui.dialog id="mobile-menu-dialog" title="Menu petugas" description="Pilih halaman yang tersedia untuk peran Anda." :sheet="true">
                    <nav class="grid gap-1" aria-label="Menu petugas seluler">
                        @can('register-visits')<a href="{{ route('visits.create') }}" class="flex min-h-12 items-center gap-3 rounded-xl px-3 font-semibold hover:bg-muted"><x-icon name="visits" />Pendaftaran kunjungan</a>@endcan
                        @can('manage-master-data')
                            <a href="{{ route('admin.master-data', ['resource' => 'poli']) }}" class="flex min-h-12 items-center gap-3 rounded-xl px-3 font-semibold hover:bg-muted"><x-icon name="departments" />Data poli</a>
                            <a href="{{ route('admin.master-data', ['resource' => 'loket']) }}" class="flex min-h-12 items-center gap-3 rounded-xl px-3 font-semibold hover:bg-muted"><x-icon name="counters" />Data loket</a>
                            <a href="{{ route('admin.master-data', ['resource' => 'dokter']) }}" class="flex min-h-12 items-center gap-3 rounded-xl px-3 font-semibold hover:bg-muted"><x-icon name="doctors" />Data dokter</a>
                            <a href="{{ route('admin.master-data', ['resource' => 'jadwal-dokter']) }}" class="flex min-h-12 items-center gap-3 rounded-xl px-3 font-semibold hover:bg-muted"><x-icon name="schedules" />Jadwal dokter</a>
                            <a href="{{ route('admin.master-data', ['resource' => 'pengaturan']) }}" class="flex min-h-12 items-center gap-3 rounded-xl px-3 font-semibold hover:bg-muted"><x-icon name="settings" />Pengaturan</a>
                        @endcan
                        @can('manage-users')<a href="{{ route('admin.users') }}" class="flex min-h-12 items-center gap-3 rounded-xl px-3 font-semibold hover:bg-muted"><x-icon name="users" />Pengguna</a>@endcan
                        @can('review-audit-logs')<a href="{{ route('admin.audit') }}" class="flex min-h-12 items-center gap-3 rounded-xl px-3 font-semibold hover:bg-muted"><x-icon name="audit" />Riwayat aktivitas</a>@endcan
                        @can('change-own-password', auth()->user())<a href="{{ route('account.password') }}" class="flex min-h-12 items-center gap-3 rounded-xl px-3 font-semibold hover:bg-muted"><x-icon name="password" />Ubah kata sandi</a>@endcan
                        <form method="post" action="{{ route('logout') }}" class="border-t border-border pt-2">@csrf<button type="submit" class="flex min-h-12 w-full items-center gap-3 rounded-xl px-3 text-left font-semibold text-destructive hover:bg-muted"><x-icon name="logout" />Keluar</button></form>
                    </nav>
                </x-ui.dialog>
                <x-ui.dialog id="command-dialog" class="ui-command-dialog" title="Cari halaman" description="Pencarian hanya menampilkan menu yang dapat Anda buka.">
                    <label for="command-search" class="sr-only">Cari menu</label>
                    <div class="relative"><x-icon name="search" class="pointer-events-none absolute left-3 top-3 size-5 text-muted-foreground" /><input id="command-search" data-command-focus type="search" autocomplete="off" placeholder="Ketik nama menu..." class="min-h-11 w-full rounded-xl border border-border bg-background py-2 pl-10 pr-3 text-foreground placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"></div>
                    <nav class="mt-3 grid max-h-80 gap-1 overflow-y-auto" aria-label="Hasil pencarian menu">
                        <a data-command-item href="{{ route('home') }}" class="flex min-h-11 items-center gap-3 rounded-lg px-3 text-sm font-semibold hover:bg-muted"><x-icon name="home" />Ringkasan</a>
                        @can('view-queue')<a data-command-item href="{{ route('queue.index') }}" class="flex min-h-11 items-center gap-3 rounded-lg px-3 text-sm font-semibold hover:bg-muted"><x-icon name="queue" />Antrean layanan</a>@endcan
                        @can('manage-patients')<a data-command-item href="{{ route('patients.index') }}" class="flex min-h-11 items-center gap-3 rounded-lg px-3 text-sm font-semibold hover:bg-muted"><x-icon name="patients" />Pasien</a>@endcan
                        @can('register-visits')<a data-command-item href="{{ route('visits.create') }}" class="flex min-h-11 items-center gap-3 rounded-lg px-3 text-sm font-semibold hover:bg-muted"><x-icon name="visits" />Pendaftaran kunjungan</a>@endcan
                        @can('view-reports')<a data-command-item href="{{ route('reports.index') }}" class="flex min-h-11 items-center gap-3 rounded-lg px-3 text-sm font-semibold hover:bg-muted"><x-icon name="reports" />Laporan</a>@endcan
                        @can('manage-master-data')<a data-command-item href="{{ route('admin.master-data', ['resource' => 'poli']) }}" class="flex min-h-11 items-center gap-3 rounded-lg px-3 text-sm font-semibold hover:bg-muted"><x-icon name="departments" />Data poli</a>@endcan
                        @can('manage-users')<a data-command-item href="{{ route('admin.users') }}" class="flex min-h-11 items-center gap-3 rounded-lg px-3 text-sm font-semibold hover:bg-muted"><x-icon name="users" />Pengguna</a>@endcan
                        @can('review-audit-logs')<a data-command-item href="{{ route('admin.audit') }}" class="flex min-h-11 items-center gap-3 rounded-lg px-3 text-sm font-semibold hover:bg-muted"><x-icon name="audit" />Riwayat aktivitas</a>@endcan
                        <p data-command-empty hidden class="px-3 py-6 text-center text-sm text-muted-foreground">Menu tidak ditemukan.</p>
                    </nav>
                </x-ui.dialog>
            </div>
        @else
            <div class="flex min-h-screen flex-col">
                <header class="border-b border-border bg-surface"><div class="mx-auto flex min-h-16 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8"><a href="{{ route('public.home') }}" class="flex items-center gap-3 rounded-lg font-bold text-foreground focus-visible:outline-offset-4"><span class="ui-icon-tint flex size-10 items-center justify-center rounded-xl"><x-icon name="sparkles" /></span><span>Klinik Pratama</span></a><a href="{{ route('public.home') }}" class="rounded-lg px-3 py-2 text-sm font-semibold text-muted-foreground hover:bg-muted hover:text-foreground">Beranda</a></div></header>
                <main id="konten" class="mx-auto flex w-full max-w-7xl flex-1 items-center px-4 py-10 sm:px-6 lg:px-8"><div class="mx-auto w-full max-w-md">{{ $slot }}</div></main>
                <footer class="px-4 py-5 text-center text-xs text-muted-foreground">Sistem pendaftaran dan antrean klinik</footer>
            </div>
        @endauth
        @livewireScripts
    </body>
</html>
