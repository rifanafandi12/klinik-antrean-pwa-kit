# Spesifikasi PWA

## 1. Prinsip

PWA di sini berfungsi sebagai aplikasi yang dapat dipasang dan memuat cepat. Karena aplikasi memuat data pasien, **sistem tidak dirancang untuk bekerja offline penuh**. Saat offline, pengguna melihat halaman penjelasan dan menjalankan prosedur manual cadangan (NFR-06).

## 2. Manifest

Berkas `public/manifest.webmanifest` (atau dihasilkan oleh plugin PWA untuk Vite):

| Properti | Nilai |
|---|---|
| name | Antrean Klinik |
| short_name | Antrean |
| start_url | `/` |
| scope | `/` |
| display | `standalone` |
| orientation | `any` |
| lang | `id` |
| theme_color dan background_color | ditentukan pada rancangan UI |
| icons | 192x192, 512x512, dan versi maskable |

Sertakan `<link rel="manifest">`, `theme-color`, dan ikon Apple touch pada layout.

## 3. Service worker

| Jenis sumber daya | Strategi |
|---|---|
| Aset build statis (CSS, JS, font, ikon) | Precache dengan versi, pembaruan saat deploy |
| Halaman HTML terautentikasi | Jangan di-cache. Selalu jaringan |
| Respons yang memuat data pasien atau tiket | Jangan di-cache |
| Layar antrean (`/display`) | Jaringan dahulu; jika gagal tampilkan status "menunggu koneksi" tanpa data lama |
| Navigasi saat offline | Tampilkan `offline.html` statis berisi prosedur manual |

Aturan: service worker hanya melayani dari cache untuk aset statis dan `offline.html`. Pemeriksaan ini diuji secara manual di DevTools dan didokumentasikan.

Alur pembaruan: deteksi versi baru, tampilkan pesan "Pembaruan tersedia" dengan tombol muat ulang. Jangan memaksa muat ulang saat pengguna sedang mengisi formulir.

Saat logout: hapus cache dinamis dan state lokal.

## 4. Pemasangan

- Syarat: HTTPS, manifest valid, service worker terdaftar.
- Tampilkan ajakan pasang yang tidak mengganggu (tombol pada menu), bukan jendela otomatis.

## 5. Mode layar antrean

Rute `/display?key=...` untuk perangkat kiosk: layar penuh, teks besar, kontras tinggi, pembaruan fetch setiap empat detik, tanpa kontrol navigasi, dan tidak memuat data lama ketika koneksi gagal. Kunci acak minimal 64 karakter dikelola admin pada pengaturan. `Referrer-Policy: no-referrer` dipasang karena kunci berada di URL. Penerapan Screen Wake Lock belum dilakukan dan dapat ditambahkan bila dukungan browser klinik telah dipastikan.

## 6. Penerimaan

- Lighthouse kategori PWA: installable lolos, service worker dan manifest valid.
- Lighthouse Performance dan Accessibility pada halaman utama dan layar antrean dengan target internal 90 atau lebih (ukur dan catat hasil nyata).
- Uji manual: matikan jaringan, halaman offline muncul, tidak ada data pasien dari cache.
- Notifikasi push dan sinkronisasi latar belakang di luar lingkup versi 1.
