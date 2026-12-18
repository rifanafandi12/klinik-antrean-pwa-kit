# Sistem Pendaftaran dan Antrean Pasien Klinik Pratama

Aplikasi web progresif untuk membantu pendaftaran dan pengelolaan antrean di klinik pratama. Proyek ini dibuat untuk mata kuliah IF517 Manajemen Proyek Teknologi Informasi, kasus K3, STMIK Pelita Nusantara.

## Status

Prompt 0 sampai Prompt 7a serta UI-1 selesai pada cabang pengembangan: autentikasi dan peran, master data, pasien/kunjungan, antrean, halaman publik dan laporan agregat, PWA-lite, alat UAT/impor/benchmark, dan fondasi antarmuka. Tinjau skenario penerimaan di `docs/10-UAT-SKENARIO.md`; hasil UAT pemilik dan UI-2 belum selesai.

## Teknologi

- Laravel 13 dengan PHP runtime minimum 8.3; pengembangan dan CI memakai PHP 8.4
- MySQL 8
- Blade, Livewire 4, Tailwind CSS 4, dan Vite
- Pest, Laravel Pint, dan Larastan

## Tampilan

Portal publik berada di `/` dan hanya menampilkan tautan layanan. Ruang kerja petugas berada di `/dashboard`; menu dan ubin akses cepat mengikuti izin setiap peran. Antarmuka mendukung tema terang, gelap, dan sistem serta navigasi responsif. Keputusan desain dan tangkapan layar pada lebar 375, 768, dan 1280 piksel tersedia di `docs/11-UI-DESIGN.md`.

## Menjalankan secara lokal

1. Siapkan PHP 8.4+, Composer, Node.js 22+, npm, dan MySQL 8. PHP 8.3 dapat digunakan untuk runtime produksi dengan dependensi pengembangan tidak dipasang (`composer install --no-dev`).
2. Buat basis data kosong bernama `klinik_antrean`.
3. Instal dependensi dan salin konfigurasi lokal:

```bash
composer install
cp .env.example .env
php artisan key:generate
```

4. Sesuaikan `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` di `.env`. Jangan commit file tersebut.
5. Jalankan migrasi, buat data contoh lokal (kata sandi acak akun baru dicetak sekali), dan instal dependensi aset:

```bash
php artisan migrate --seed
npm ci
```

6. Jalankan `php artisan serve` dan `npm run dev` pada dua terminal. Aplikasi tersedia di http://localhost:8000. Masuk memakai salah satu akun contoh yang ditampilkan saat seeding lokal. Untuk membuat admin pertama di produksi, jalankan `php artisan app:create-initial-admin` secara interaktif; seeder demo tidak membuat akun di produksi. Jangan gunakan aplikasi untuk layanan klinik sebelum alur dan kontrol keamanan yang tercantum dalam dokumen proyek selesai serta diuji.

## Pengujian dan pemeriksaan

```bash
php artisan test
./vendor/bin/pint --test
./vendor/bin/phpstan analyse
npm run build
```

Profil default memakai SQLite in-memory. Untuk menguji dengan MySQL, siapkan akun dan database khusus seperti pada `docs/07-TESTING.md`, salin `.env.testing.example` menjadi `.env.testing`, jalankan `php artisan key:generate --env=testing`, lalu jalankan migrasi dan `php vendor/bin/pest --configuration=phpunit.mysql.xml`.

## Dokumentasi

- `AGENTS.md`: aturan kerja dan privasi
- `docs/01-PRD.md`: kebutuhan produk dan aturan bisnis
- `docs/02-ARCHITECTURE.md`: keputusan arsitektur
- `docs/03-DATABASE.md`: rancangan basis data
- `docs/04-SECURITY-PRIVACY.md`: kontrol keamanan dan privasi
- `docs/05-PWA-SPEC.md`: spesifikasi PWA
- `docs/06-SPRINT-PROMPTS.md`: cakupan tiap sprint
- `docs/07-TESTING.md`: strategi pengujian
- `docs/08-GIT-WORKFLOW.md`: cabang, commit, dan CI
- `docs/09-AI-USAGE-LOG.md`: catatan penggunaan AI
- `docs/10-UAT-SKENARIO.md`: skenario uji penerimaan pengguna
- `docs/11-UI-DESIGN.md`: token, navigasi, komponen, dan keputusan desain antarmuka

## Batasan

Sistem tidak menyimpan diagnosis, resep, hasil pemeriksaan, alamat pasien, maupun rekam medis klinis. Rincian data dan kontrol yang direncanakan ada di dokumen privasi.
