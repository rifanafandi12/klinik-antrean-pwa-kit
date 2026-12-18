<!doctype html>
<html lang="id" data-theme="system">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#345f9e">
        <meta name="color-scheme" content="light dark">
        <link rel="manifest" href="/manifest.webmanifest">
        <link rel="apple-touch-icon" href="/icons/icon-192.png">
        <title>{{ $clinicName ?? 'Layanan Klinik' }} - Sistem Antrean Klinik</title>
        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @endif
    </head>
    <body class="min-h-screen bg-background font-sans text-foreground antialiased">
        <div class="absolute right-4 top-4 sm:right-6 sm:top-6"><label for="theme-select" class="sr-only">Tema tampilan</label><select id="theme-select" data-theme-select class="min-h-10 rounded-xl border border-border bg-surface px-2 text-sm text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"><option value="system">Sesuai perangkat</option><option value="light">Terang</option><option value="dark">Gelap</option></select></div>
        <a href="#konten" class="sr-only fixed left-4 top-4 z-50 rounded-lg bg-surface px-4 py-3 font-semibold shadow-card focus:not-sr-only focus:outline-none focus:ring-2 focus:ring-ring">Lewati ke konten utama</a>
        <main id="konten" class="mx-auto flex min-h-screen w-full max-w-6xl flex-col justify-center px-4 py-12 sm:px-6 lg:px-8">
            <div class="mx-auto w-full max-w-4xl">
                <header class="mb-10 text-center sm:mb-14">
                    <span class="ui-icon-tint mx-auto flex size-14 items-center justify-center rounded-2xl"><x-icon name="sparkles" class="size-7" /></span>
                    <p class="mt-5 text-sm font-bold uppercase tracking-[0.18em] text-primary">Sistem pendaftaran dan antrean</p>
                    <h1 class="mt-3 text-3xl font-bold tracking-tight text-foreground sm:text-5xl">{{ $clinicName ?? 'Layanan Klinik' }}</h1>
                    <p class="mx-auto mt-4 max-w-xl text-base leading-7 text-muted-foreground">Pilih layanan yang Anda perlukan.</p>
                </header>
                <section class="grid gap-4 sm:grid-cols-3" aria-label="Layanan yang tersedia">
                    <a data-public-portal-item="registration" href="{{ route('public.registration') }}" class="ui-card group flex min-h-52 flex-col items-center justify-center p-6 text-center focus-visible:outline-offset-4">
                        <span class="ui-icon-tint flex size-14 items-center justify-center rounded-2xl transition group-hover:scale-105"><x-icon name="visits" class="size-7" /></span>
                        <span class="mt-5 text-lg font-bold text-foreground">Daftar Online</span>
                        <span class="mt-2 text-sm leading-6 text-muted-foreground">Daftarkan kunjungan untuk hari ini.</span>
                        <span class="mt-4 inline-flex min-h-10 items-center gap-2 rounded-xl bg-primary px-4 text-sm font-bold text-primary-foreground">Mulai daftar <x-icon name="arrow-right" class="size-4" /></span>
                    </a>
                    <button data-public-portal-item="ticket" type="button" data-dialog-open="ticket-lookup-dialog" class="ui-card group flex min-h-52 flex-col items-center justify-center p-6 text-center focus-visible:outline-offset-4">
                        <span class="ui-icon-tint flex size-14 items-center justify-center rounded-2xl transition group-hover:scale-105"><x-icon name="ticket" class="size-7" /></span>
                        <span class="mt-5 text-lg font-bold text-foreground">Cek Tiket</span>
                        <span class="mt-2 text-sm leading-6 text-muted-foreground">Lihat status dari tautan tiket Anda.</span>
                        <span class="mt-4 inline-flex min-h-10 items-center gap-2 rounded-xl border border-border bg-surface px-4 text-sm font-bold text-foreground">Masukkan token <x-icon name="arrow-right" class="size-4" /></span>
                    </button>
                    <a data-public-portal-item="staff-login" href="{{ route('login') }}" class="ui-card group flex min-h-52 flex-col items-center justify-center p-6 text-center focus-visible:outline-offset-4">
                        <span class="ui-icon-tint flex size-14 items-center justify-center rounded-2xl transition group-hover:scale-105"><x-icon name="shield" class="size-7" /></span>
                        <span class="mt-5 text-lg font-bold text-foreground">Masuk Petugas</span>
                        <span class="mt-2 text-sm leading-6 text-muted-foreground">Buka ruang kerja petugas klinik.</span>
                        <span class="mt-4 inline-flex min-h-10 items-center gap-2 rounded-xl border border-border bg-surface px-4 text-sm font-bold text-foreground">Masuk <x-icon name="arrow-right" class="size-4" /></span>
                    </a>
                </section>
                <p class="mt-8 text-center text-xs leading-5 text-muted-foreground">Portal ini tidak menampilkan data pasien atau informasi antrean.</p>
            </div>
        </main>
        <x-ui.dialog id="ticket-lookup-dialog" title="Cek tiket antrean" description="Masukkan token dari tautan tiket yang Anda terima.">
            <form data-ticket-lookup method="dialog" class="space-y-4">
                <x-ui.input id="ticket-token" label="Token tiket" name="ticket_token" autocomplete="off" autocapitalize="none" spellcheck="false" data-dialog-focus required minlength="40" maxlength="40" pattern="[A-Za-z0-9]{40}" hint="Token berisi 40 huruf atau angka." />
                <div class="flex flex-wrap justify-end gap-2">
                    <x-ui.button variant="secondary" data-dialog-close>Tutup</x-ui.button>
                    <x-ui.button type="submit"><x-icon name="search" class="size-4" />Buka tiket</x-ui.button>
                </div>
            </form>
            <noscript><p class="mt-4 text-sm text-muted-foreground">Untuk melihat tiket, buka kembali tautan tiket yang Anda terima.</p></noscript>
        </x-ui.dialog>
    </body>
</html>
