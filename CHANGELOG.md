# Changelog

Format mengikuti Keep a Changelog dan penomoran semantik.

## [Unreleased]

### Fixed

- Memusatkan dialog pada desktop dan memastikan pencarian menu memakai kelas posisi khusus; panel menu seluler tetap menempel di bawah.

### Changed

- Menghapus pemilih dan perilaku tema gelap; seluruh halaman aplikasi, layar antrean, dan prosedur offline kini menetapkan skema terang.
- Seeder akun demo lokal/testing dapat memakai `DEMO_USER_PASSWORD` dari `.env` untuk mengatur kata sandi seluruh peran; nilai bawaan tetap acak.

### Added
- Menambahkan fondasi desain responsif dengan tema terang, gelap, sistem, komponen Blade anonim, ikon lokal berlisensi ISC, dan preferensi tema tersimpan.
- Memisahkan portal publik minim data pada `/` dari dashboard petugas `/dashboard`; login berhasil dan sesi aktif di portal berakhir di dashboard yang tetap dilindungi middleware dan Gate/Policy.
- Menambahkan navigasi samping yang dapat diciutkan, navigasi bawah dan ubin dashboard sesuai izin, penanda `aria-current`, pencarian menu `Ctrl+K`, ringkasan agregat berperan, serta grafik tujuh hari untuk admin dan manajer.
- Menyegarkan login, dialog cek tiket berbasis token, palet manifest/ikon PWA, dan tampilan manual offline; cache service worker dinaikkan ke `klinik-pwa-v2`.
- Menambahkan test allow-list portal, inventaris route publik, pengalihan root/login, navigasi seluler, dan sentinel privasi dashboard.

- Panduan UAT simulasi 60 menit untuk TC01–TC12, formulir temuan yang aman, dan pemetaan ke bukti test otomatis.
- Perintah `patients:import-csv` dengan validasi, deteksi duplikat, dry-run, pemrosesan per potongan, audit tanpa nilai pribadi, dan contoh CSV fiktif; migrasi indeks nama/tanggal lahir.
- Generator data benchmark lokal/testing dan pengukuran pencarian pasien, papan antrean, `/display`, serta laporan pada SQLite dan MySQL 8.4.3; hasil aktual dan pemeriksaan aksesibilitas dicatat di `docs/07-TESTING.md`.
- PWA-lite dengan manifest dan ikon pemasangan, service worker cache aset terbatas, halaman prosedur offline, dan tombol layar penuh kiosk.
- Pairing kiosk sekali pakai berumur 10 menit dengan cookie terproteksi, audit pencabutan, penghapusan cache saat logout, inventaris route publik, dan test CSP tanpa `unsafe-eval`.
- Pembaruan transitive Guzzle dan Symfony untuk menutup advisori Composer yang terbit pada 2026-12-17; tidak ada dependensi langsung baru.
- Allowlist tiket publik dengan loket hanya saat dipanggil/dilayani, metrik laporan dengan penyebut `done + no_show`, jumlah belum selesai dan label sementara hari berjalan, serta perintah audit penutupan tiket hari sebelumnya yang dijadwalkan pukul 00:10 WIB.
- Layar antrean publik dengan pairing kiosk, pendaftaran online same-day dengan kuota/rate limit dan honeypot, pasien belum terverifikasi serta verifikasi/penggabungan manual, tiket publik kedaluwarsa WIB, laporan agregat per poli, ekspor CSV aman dari formula, migrasi `verified_at`, test privasi dan akses.
- Penerbitan tiket antrean atomik berbasis tanggal layanan WIB, state machine status tunggal, aksi panggil/panggil ulang/layani/selesai/batal/pulihkan, pencatatan timestamp dan audit, papan antrean Livewire minim data, serta seeder antrean fiktif lokal/testing.
- Test tabel transisi penuh, siklus dan otorisasi antrean, pemulihan no-show dengan pemeriksaan kunjungan aktif, pergantian tanggal WIB, serta alokasi serentak 20 proses pada MySQL.
- Migrasi dan model pasien serta kunjungan, nomor pasien acak, pencarian melalui HMAC, enkripsi nomor identitas, formulir dan halaman detail terlindungi, pencatatan consent, serta pencegahan kunjungan ganda lintas MySQL/SQLite.
- Actions pasien/kunjungan, pembatasan akses untuk nurse dan manager, test privasi, serta opsi `PATIENT_HASH_KEY` tanpa nilai rahasia.
- Login/logout Laravel, throttle per surel dan IP, pengelolaan akun dan kata sandi, Policy/Gate per peran, audit log append-only dengan filter, perintah admin pertama untuk produksi, serta header keamanan.
- Matriks akses awal di PRD dan kebijakan seed akun demo yang membatasi pembuatan akun ke `local` dan `testing`.
- Skema dan model master data poli, loket, dokter, jadwal dokter, pengaturan, enum peran, factory fiktif, serta seeder idempoten dengan akun contoh untuk setiap peran.
- CRUD master data Livewire berbahasa Indonesia dengan Policy admin, validasi, serta navigasi responsif dan aksesibel.
- Test enum peran, otorisasi, CRUD seluruh entitas, dan idempotensi seeder.
- Dokumen perencanaan awal (PRD, arsitektur, database, keamanan, PWA, pengujian, alur Git).
- Kerangka Laravel 13 dengan Livewire dan Tailwind, konfigurasi MySQL, locale Indonesia, serta zona waktu Asia/Jakarta.
- Halaman awal berbahasa Indonesia, konfigurasi Pest, Pint, Larastan, dan workflow CI.
- Profil Pest/MySQL terpisah dari SQLite bawaan, contoh konfigurasi lokal `.env.testing`, serta kebijakan PHP runtime 8.3 dan pengembangan 8.4.
- Workflow CI MySQL menguji rollback migrasi dan menjalankan migrasi ulang sebelum test.

### Changed
- Mengganti Vite Plus dengan Vite standar dan mencatat alasan paket langsung di dokumen arsitektur.

### Fixed
- Mematok server development Vite ke `127.0.0.1:5173` agar script, stylesheet, dan HMR cocok dengan CSP lokal; port tetap mencegah Vite berpindah ke port yang tidak diizinkan.
- Menghapus `autofocus` pada formulir login agar tautan lewati ke konten tetap menjadi titik awal navigasi keyboard.
