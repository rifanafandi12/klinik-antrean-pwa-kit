# Spesifikasi PWA-lite

## Tujuan

PWA-lite dapat dipasang, menampilkan layar kiosk di `/display`, dan menyediakan prosedur manual ketika perangkat offline. Aplikasi tidak bekerja offline dan tidak menyimpan halaman atau data antrean untuk digunakan kemudian.

## Manifest dan ikon

`public/manifest.webmanifest` memakai bahasa `id`, `display: standalone`, nama singkat Antrean Klinik, dan tiga ikon PNG: 192x192, 512x512, serta 512x512 dengan `purpose: maskable`. Layout aplikasi, publik, tiket, dan layar kiosk menautkan manifest. Pemasangan memerlukan HTTPS atau localhost; browser menyediakan perintah pemasangan.

## Service worker

`public/service-worker.js` ditulis tangan tanpa plugin PWA. Ia hanya menyimpan `offline.html` dan tiga ikon pada cache bernama versi. Saat aktivasi, cache versi lama dengan awalan aplikasi dihapus. Navigasi selalu meminta jaringan; jika gagal, service worker menampilkan halaman prosedur offline. Permintaan selain navigasi dan ikon diteruskan langsung ke jaringan dan responsnya tidak disimpan.

Saat logout, JavaScript meminta service worker menghapus seluruh cache aplikasi dan menunggu konfirmasi sebelum mengirim formulir logout. Jika jaringan kemudian terputus sebelum halaman offline sempat di-cache kembali, service worker memiliki salinan statis prosedur yang dikembalikan langsung tanpa menyimpannya ke cache. Perubahan service worker aktif melalui mekanisme pembaruan browser standar.

## Prosedur offline

`public/offline.html` berisi langkah kerja manual untuk petugas. Halaman ini tidak memuat data pasien. Saat koneksi putus, petugas menggunakan kartu antrean kertas, menyimpan lembar kendali di tempat terkunci, memanggil pasien hanya dengan nomor antrean, lalu merekonsiliasi catatan setelah jaringan pulih.

## Layar kiosk dan pairing

`/display` menampilkan kode antrean, nama poli, dan nama loket. Endpoint `/display/data` hanya mengirim tiga bidang itu dan memperbarui layar setiap empat detik. Tombol aksesibel mengaktifkan mode fullscreen setelah tindakan petugas karena peramban mensyaratkan interaksi pengguna. Kiosk harus online untuk menerima perubahan.

Admin membuat tautan pairing sekali pakai dari halaman Pengaturan. Token acak berlaku 10 menit. Setelah digunakan, server menyetel cookie HttpOnly, SameSite=Lax, Secure di produksi, lalu mengarahkan kiosk ke `/display` tanpa token. Cookie pairing berlaku 30 hari dan seluruh perangkat dapat dicabut admin. Kunci URL lama tidak lagi diterima.

## Pemeriksaan

- Test memeriksa manifest dan ukuran ikon.
- Test memeriksa allow-list aset service worker, strategi jaringan untuk navigasi, penghapusan cache saat logout, serta isi halaman offline.
- Pemeriksaan manual dengan DevTools memastikan halaman pasien dan JSON tidak berada di Cache Storage, logout mengosongkan cache aplikasi, dan mode offline menampilkan prosedur.
- Lighthouse dicatat apa adanya pada catatan hasil `docs/07-TESTING.md`; tidak ada target skor buatan.

Notifikasi push, sinkronisasi latar belakang, antrean offline, dan penyimpanan respons dinamis berada di luar lingkup.
