<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <meta name="theme-color" content="#0f766e">
    <meta name="color-scheme" content="light">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="apple-touch-icon" href="/icons/icon-192.png">
    <meta http-equiv="Cache-Control" content="no-store">
    <title>Tiket Antrean - Sistem Antrean Klinik</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body class="min-h-screen bg-slate-50 px-4 py-10 text-slate-950">
    <main class="mx-auto max-w-xl rounded-2xl border border-slate-300 bg-white p-6 text-center shadow-sm sm:p-10">
        <p class="text-sm font-semibold uppercase tracking-wide text-teal-900">Tiket antrean</p>
        <h1 class="sr-only">Informasi tiket antrean</h1>
        <dl data-ticket-allowlist class="mt-4 grid gap-4 border-t border-slate-200 pt-6 text-left sm:grid-cols-2">
            <div data-ticket-field="code"><dt class="text-sm text-slate-700">Kode antrean</dt><dd class="mt-1 font-mono text-5xl font-bold text-slate-950 sm:text-7xl">{{ $code }}</dd></div>
            <div data-ticket-field="poli"><dt class="text-sm text-slate-700">Poli</dt><dd class="mt-1 text-xl font-semibold">{{ $poliName }}</dd></div>
            <div data-ticket-field="status"><dt class="text-sm text-slate-700">Status</dt><dd class="mt-1 text-lg font-semibold">{{ $status }}</dd></div>
            <div data-ticket-field="ahead"><dt class="text-sm text-slate-700">Antrean di depan</dt><dd class="mt-1 text-lg font-semibold">{{ $ahead }}</dd></div>
            @if ($counterName !== null)
                <div data-ticket-field="counter"><dt class="text-sm text-slate-700">Loket</dt><dd class="mt-1 text-lg font-semibold">{{ $counterName }}</dd></div>
            @endif
        </dl>
        <p class="mt-8 text-sm text-slate-700">Tautan ini berlaku pada tanggal layanan di zona waktu WIB. Jangan bagikan tautan ini kepada orang lain.</p>
    </main>
</body>
</html>
