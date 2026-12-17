<!doctype html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#0f766e">
        <link rel="manifest" href="/manifest.webmanifest">
        <link rel="apple-touch-icon" href="/icons/icon-192.png">
        <title>{{ $title ?? 'Administrasi Klinik' }} - Sistem Antrean Klinik</title>
        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @endif
        @livewireStyles
    </head>
    <body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
        <a href="#konten" class="sr-only z-50 rounded bg-white p-3 text-teal-900 focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:ring-2 focus:ring-teal-700">
            Lewati ke konten utama
        </a>
        <header class="border-b border-slate-200 bg-white">
            <div class="mx-auto flex max-w-7xl flex-col gap-4 px-4 py-4 sm:px-6 lg:px-8">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <a href="{{ route('home') }}" class="text-lg font-bold text-teal-900 focus:outline-2 focus:outline-offset-4 focus:outline-teal-700">
                        Sistem Antrean Klinik
                    </a>
                    @auth
                        <p class="text-sm text-slate-700">{{ auth()->user()->name }} · {{ auth()->user()->role->label() }}</p>
                    @endauth
                </div>
                <nav aria-label="Navigasi utama" class="flex flex-wrap gap-x-5 gap-y-2 text-sm font-semibold">
                    @guest
                        <a class="rounded text-teal-900 underline-offset-4 hover:underline focus:outline-2 focus:outline-offset-2 focus:outline-teal-700" href="{{ route('login') }}">Masuk</a>
                    @endguest
                    @can('viewAny', \App\Models\Poli::class)
                        <a class="rounded text-teal-900 underline-offset-4 hover:underline focus:outline-2 focus:outline-offset-2 focus:outline-teal-700" href="{{ route('admin.master-data', ['resource' => 'poli']) }}">Poli</a>
                        <a class="rounded text-teal-900 underline-offset-4 hover:underline focus:outline-2 focus:outline-offset-2 focus:outline-teal-700" href="{{ route('admin.master-data', ['resource' => 'loket']) }}">Loket</a>
                        <a class="rounded text-teal-900 underline-offset-4 hover:underline focus:underline focus:outline-2 focus:outline-offset-2 focus:outline-teal-700" href="{{ route('admin.master-data', ['resource' => 'dokter']) }}">Dokter</a>
                        <a class="rounded text-teal-900 underline-offset-4 hover:underline focus:outline-2 focus:outline-offset-2 focus:outline-teal-700" href="{{ route('admin.master-data', ['resource' => 'jadwal-dokter']) }}">Jadwal dokter</a>
                        <a class="rounded text-teal-900 underline-offset-4 hover:underline focus:outline-2 focus:outline-offset-2 focus:outline-teal-700" href="{{ route('admin.master-data', ['resource' => 'pengaturan']) }}">Pengaturan</a>
                    @endcan
                    @can('manage-users')
                        <a class="rounded text-teal-900 underline-offset-4 hover:underline focus:outline-2 focus:outline-offset-2 focus:outline-teal-700" href="{{ route('admin.users') }}">Pengguna</a>
                    @endcan
                    @can('review-audit-logs')
                        <a class="rounded text-teal-900 underline-offset-4 hover:underline focus:outline-2 focus:outline-offset-2 focus:outline-teal-700" href="{{ route('admin.audit') }}">Riwayat aktivitas</a>
                    @endcan
                    @can('manage-patients')
                        <a class="rounded text-teal-900 underline-offset-4 hover:underline focus:outline-2 focus:outline-offset-2 focus:outline-teal-700" href="{{ route('patients.index') }}">Pasien</a>
                        <a class="rounded text-teal-900 underline-offset-4 hover:underline focus:outline-2 focus:outline-offset-2 focus:outline-teal-700" href="{{ route('visits.create') }}">Daftar kunjungan</a>
                    @endcan
                    @can('view-queue')
                        <a class="rounded text-teal-900 underline-offset-4 hover:underline focus:outline-2 focus:outline-offset-2 focus:outline-teal-700" href="{{ route('queue.index') }}">Antrean layanan</a>
                    @endcan
                    @can('view-reports')
                        <a class="rounded text-teal-900 underline-offset-4 hover:underline focus:outline-2 focus:outline-offset-2 focus:outline-teal-700" href="{{ route('reports.index') }}">Laporan</a>
                    @endcan
                    @auth
                        @can('change-own-password', auth()->user())
                            <a class="rounded text-teal-900 underline-offset-4 hover:underline focus:outline-2 focus:outline-offset-2 focus:outline-teal-700" href="{{ route('account.password') }}">Ubah kata sandi</a>
                        @endcan
                        <form method="post" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="min-h-11 rounded px-2 font-semibold text-teal-900 underline underline-offset-2 focus:outline-2 focus:outline-offset-2 focus:outline-teal-700">Keluar</button>
                        </form>
                    @endauth
                </nav>
            </div>
        </header>
        <main id="konten" class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
            {{ $slot }}
        </main>
        @livewireScripts
    </body>
</html>
