'use strict';

const CACHE_PREFIX = 'klinik-pwa-';
const CACHE_NAME = `${CACHE_PREFIX}v2`;
const STATIC_ASSETS = [
    '/offline.html',
    '/icons/icon-192.png',
    '/icons/icon-512.png',
    '/icons/icon-512-maskable.png',
];
const OFFLINE_FALLBACK = `<!doctype html><html lang="id"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#345f9e"><title>Layanan sementara offline - Antrean Klinik</title><style>body{font-family:system-ui,sans-serif;background:#f4f7fc;color:#142238;padding:1rem}main{max-width:44rem;margin:8vh auto;padding:2rem;border:1px solid #d7e0ed;border-radius:1rem;background:white;box-shadow:0 8px 24px #19315214}h1{color:#244e88}li,p{line-height:1.6}li{margin-block:.75rem}@media(prefers-color-scheme:dark){body{background:#0b1220;color:#eaf0fa}main{background:#111c2e;border-color:#2a3b55}h1{color:#91b5f4}}</style><body><main><h1>Aplikasi sedang offline</h1><p>Jaringan klinik belum tersedia. Gunakan prosedur manual sementara sampai petugas memastikan aplikasi dapat digunakan kembali.</p><ol><li>Petugas pendaftaran memberi nomor urut pada kartu antrean kertas sesuai urutan kedatangan.</li><li>Petugas memanggil pasien dengan nomor antrean, bukan dengan nama pada layar publik.</li><li>Catat nomor yang sudah dipanggil, sedang dilayani, selesai, atau batal pada lembar kendali yang disimpan petugas.</li><li>Simpan lembar dan formulir kertas di tempat terkunci; batasi akses kepada petugas klinik.</li><li>Setelah jaringan pulih, koordinator memeriksa urutan dan merekonsiliasi catatan manual dengan aplikasi.</li></ol><p>Jangan menaruh data pasien pada layar publik. Hubungi koordinator layanan bila gangguan berlanjut.</p></main></body></html>`;

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(CACHE_NAME).then((cache) => cache.addAll(STATIC_ASSETS)));
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(keys
                .filter((key) => key.startsWith(CACHE_PREFIX) && key !== CACHE_NAME)
                .map((key) => caches.delete(key))))
            .then(() => self.clients.claim()),
    );
});

self.addEventListener('message', (event) => {
    if (event.data?.type !== 'CLEAR_APP_CACHE') {
        return;
    }

    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(keys
                .filter((key) => key.startsWith(CACHE_PREFIX))
                .map((key) => caches.delete(key))))
            .then(() => event.ports[0]?.postMessage({ type: 'CLEAR_APP_CACHE_DONE' })),
    );
});

self.addEventListener('fetch', (event) => {
    const request = event.request;
    const url = new URL(request.url);

    if (request.method !== 'GET' || url.origin !== self.location.origin) {
        return;
    }

    if (STATIC_ASSETS.includes(url.pathname)) {
        event.respondWith(
            caches.open(CACHE_NAME).then((cache) => cache.match(request).then((cached) => cached || fetch(request))),
        );

        return;
    }

    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request).catch(() => caches.open(CACHE_NAME)
                .then((cache) => cache.match('/offline.html'))
                .then((offline) => offline || new Response(OFFLINE_FALLBACK, {
                    headers: { 'Content-Type': 'text/html; charset=utf-8', 'Cache-Control': 'no-store' },
                }))),
        );
    }
});
