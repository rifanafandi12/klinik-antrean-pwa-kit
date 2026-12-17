<!doctype html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#0f766e">
        <link rel="manifest" href="/manifest.webmanifest">
        <link rel="apple-touch-icon" href="/icons/icon-192.png">
        <title>Antrean Klinik</title>

        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @endif
    </head>
    <body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
        <main class="mx-auto flex min-h-screen max-w-4xl items-center px-6 py-16">
            <section class="w-full rounded-3xl border border-slate-200 bg-white p-8 shadow-sm sm:p-12" aria-labelledby="page-title">
                <p class="mb-6 inline-flex rounded-full bg-teal-50 px-4 py-2 text-sm font-semibold text-teal-800">
                    Sistem Pendaftaran dan Antrean Pasien
                </p>
                <h1 id="page-title" class="max-w-2xl text-3xl font-bold tracking-tight sm:text-5xl">
                    Klinik Pratama
                </h1>
                <p class="mt-6 max-w-2xl text-lg leading-8 text-slate-600">
                    Kerangka awal aplikasi antrean telah siap. Fitur pendaftaran dan pengelolaan antrean akan dibangun bertahap.
                </p>
                <div class="mt-10 border-t border-slate-200 pt-6 text-sm text-slate-500">
                    <p>Gunakan prosedur pendaftaran manual klinik selama aplikasi belum digunakan untuk layanan.</p>
                </div>
            </section>
        </main>
    </body>
</html>
