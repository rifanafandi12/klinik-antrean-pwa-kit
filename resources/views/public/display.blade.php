<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <meta name="theme-color" content="#0f172a">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="apple-touch-icon" href="/icons/icon-192.png">
    <title>Layar Antrean - Sistem Antrean Klinik</title>
    <style>
        :root { color-scheme: dark; font-family: system-ui, sans-serif; background: #0f172a; color: #fff; }
        body { margin: 0; min-height: 100vh; padding: 3vh 4vw; box-sizing: border-box; }
        h1 { font-size: clamp(2rem, 5vw, 4rem); margin: 0 0 1.5rem; }
        #tickets { display: grid; gap: 1rem; grid-template-columns: repeat(auto-fit, minmax(17rem, 1fr)); }
        article { border: 2px solid #cbd5e1; border-radius: 1rem; padding: 1.25rem; background: #1e293b; }
        article strong { display: block; font-size: clamp(2.5rem, 7vw, 5rem); line-height: 1.1; }
        article p { font-size: clamp(1.25rem, 3vw, 2rem); margin: .5rem 0 0; }
        #connection { font-size: 1rem; color: #cbd5e1; }
        #fullscreen-control { min-height: 2.75rem; border: 2px solid #cbd5e1; border-radius: .5rem; padding: .5rem 1rem; background: #0f766e; color: #fff; font: inherit; font-weight: 700; }
        #fullscreen-control:focus-visible { outline: 3px solid #fff; outline-offset: 3px; }
    </style>
</head>
<body>
    <main>
        <h1>Antrean yang dipanggil</h1>
        <button id="fullscreen-control" type="button">Aktifkan layar penuh</button>
        <p id="connection" role="status" aria-live="polite">Memuat antrean…</p>
        <section id="tickets" aria-label="Antrean yang dipanggil"></section>
    </main>
    <script>
        const list = document.getElementById('tickets');
        const state = document.getElementById('connection');
        const fullscreenControl = document.getElementById('fullscreen-control');
        fullscreenControl.addEventListener('click', async () => {
            try {
                await document.documentElement.requestFullscreen();
            } catch {
                state.textContent = 'Mode layar penuh tidak tersedia di perangkat ini.';
            }
        });
        document.addEventListener('fullscreenchange', () => {
            fullscreenControl.hidden = Boolean(document.fullscreenElement);
        });
        async function refreshQueue() {
            try {
                const response = await fetch('/display/data', { cache: 'no-store', credentials: 'same-origin' });
                if (!response.ok) throw new Error('Tidak tersedia');
                const payload = await response.json();
                list.replaceChildren();
                for (const ticket of payload.tickets) {
                    const card = document.createElement('article');
                    const code = document.createElement('strong');
                    const poli = document.createElement('p');
                    const counter = document.createElement('p');
                    code.textContent = ticket.code;
                    poli.textContent = ticket.poli;
                    counter.textContent = ticket.counter;
                    card.append(code, poli, counter);
                    list.append(card);
                }
                state.textContent = payload.tickets.length ? '' : 'Belum ada antrean yang dipanggil.';
            } catch {
                list.replaceChildren();
                state.textContent = 'Sambungan terputus. Antrean akan diperbarui saat tersambung.';
            }
        }
        refreshQueue();
        window.setInterval(refreshQueue, 4000);
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('/service-worker.js').catch(() => {});
        }
    </script>
</body>
</html>
