# Arsitektur

## 1. Gambaran

Aplikasi monolit Laravel 13 dengan antarmuka Blade + Livewire. Monolit dipilih karena tim satu orang, anggaran terbatas, dan kebutuhan sederhana. Tidak ada layanan terpisah atau SPA terpisah.

```text
Browser / PWA (pengguna) ---HTTPS---> Nginx -> PHP-FPM (Laravel 13) -> MySQL 8
Layar antrean (kiosk)    ---HTTPS---> endpoint JSON publik tanpa data pribadi
                                      Queue worker (Supervisor) dan Scheduler (cron)
```

## 2. Lapisan dan struktur direktori

```text
app/
  Actions/        satu aksi bisnis per kelas (RegisterVisit, CallTicket, ...)
  Services/       logika lintas aksi (TicketNumberAllocator, AuditLogger, ...)
  Enums/          Role, TicketStatus, VisitSource, Sex
  Models/         Eloquent models
  Policies/       otorisasi per model
  Http/
    Controllers/  tipis, hanya koordinasi
    Requests/     Form Request
    Middleware/
  Livewire/       komponen UI tipis, memanggil Actions
  Console/        perintah terjadwal (anonimisasi, reset)
database/
  migrations/ seeders/ factories/
resources/
  views/ css/ js/
  pwa/            ikon dan sumber manifest
tests/
  Feature/ Unit/
```

Aturan ketergantungan: Livewire/Controller -> Actions -> Services -> Models. Model tidak memanggil Actions.

Halaman master data awal (Prompt 1) memakai satu halaman Livewire yang memilih entitas dari daftar rute tetap dan memanggil Actions penyimpanan/penghapusan. Policy `MasterDataPolicy` diterapkan pada poli, loket, dokter, jadwal, dan pengaturan. Sampai Prompt 2 memasang autentikasi, middleware sementara hanya mengizinkan lingkungan `local` dan `testing`; pada `local`, middleware masuk sebagai akun admin contoh aktif agar UI dapat diperiksa. Mekanisme ini bertanda `TODO(Prompt 2)`, mengembalikan 404 pada lingkungan lain, dan wajib diganti dengan autentikasi penuh sebelum deployment.

## 3. Modul

| Modul | Tanggung jawab | Kebutuhan |
|---|---|---|
| Auth dan peran | Login, peran, policy | FR-01 |
| Master data | Poli, loket, dokter, jadwal | FR-02 |
| Pasien | CRUD dan pencarian pasien | FR-03 |
| Kunjungan | Membuat kunjungan | FR-04, FR-10 |
| Antrean | Alokasi nomor, state machine, pemanggilan | FR-05, FR-06 |
| Tampilan publik | Layar antrean, tiket pasien | FR-07, FR-11 |
| Laporan | Agregat waktu tunggu dan kunjungan | FR-08 |
| Audit | Pencatatan akses | FR-09 |
| Pengaturan | Konfigurasi klinik | FR-12 |

## 4. Keputusan desain utama

1. **Alokasi nomor antrean atomik.** Tabel `queue_counters` (poli_id, queue_date, last_number). Dalam satu transaksi: kunci baris dengan `lockForUpdate()`, naikkan nilai, buat tiket. Batasan unik `(poli_id, queue_date, number)` sebagai pengaman kedua. Transaksi memakai percobaan ulang untuk deadlock.
2. **Pembaruan layar antrean.** Awal: polling (Livewire `wire:poll` atau fetch berkala 3 sampai 5 detik) ke endpoint JSON tanpa data pribadi. Opsi pengembangan: Laravel Reverb bila diperlukan, dicatat sebagai keputusan baru sebelum diterapkan.
3. **Pencarian data terenkripsi.** Kolom NIK dan telepon terenkripsi; pencarian lewat kolom hash HMAC (blind index) dengan kunci terpisah dari kunci enkripsi bila memungkinkan.
4. **State machine.** Seluruh transisi status lewat satu kelas (`TicketStateMachine`) yang menolak transisi tidak sah. Dilarang mengubah `status` langsung dari komponen UI.
5. **Audit.** Pencatatan lewat `AuditLogger` yang dipanggil oleh Actions, bukan tersebar di controller.
6. **Waktu.** Simpan dalam UTC; tampilkan zona waktu Asia/Jakarta (WIB). Reset nomor harian berdasarkan tanggal lokal klinik.
7. **Bootstrap antarmuka.** Kerangka memakai starter kit resmi Laravel [`laravel/blank-livewire-starter-kit`](https://laravel.com/docs/13.x/starter-kits) pada revisi `3ddad619637fbf5347bbd6583de9c2384ee2521c`. Kit kosong ini menyediakan Blade, Livewire 4, Tailwind CSS 4, dan Vite tanpa scaffold autentikasi atau Flux UI. Ini menjaga lingkup tetap kecil; autentikasi dan peran akan dirancang sesuai PRD pada sprint berikutnya.

## 5. Versi PHP dan dependensi

### 5.1 Kebijakan versi PHP

| Lingkup | Versi | Alasan |
|---|---|---|
| Runtime produksi | PHP `>=8.3`; `composer.json` memakai `^8.3` | Batas minimum Laravel 13. Instal produksi menggunakan `composer install --no-dev`, sehingga dependensi pengembangan Pest tidak ikut dipasang. |
| Pengembangan dan CI | PHP 8.4; dipatok di `.php-version` dan workflow CI | Pest 5 mensyaratkan PHP 8.4+. Pengembang dapat memakai versi lebih baru yang didukung dependensi, tetapi CI menetapkan 8.4 sebagai acuan bersama. |

### 5.2 Dependensi langsung

Daftar ini mencakup semua paket langsung yang dinyatakan di `composer.json` dan `package.json`. Paket transitif dikunci oleh `composer.lock` dan `package-lock.json`. Setiap paket tambahan di luar stack AGENTS.md memiliki alasan dan tanggal pencatatan.

| Ekosistem | Paket | Kategori | Alasan | Tanggal |
|---|---|---|---|---|
| Composer | `laravel/blank-livewire-starter-kit` (template, bukan dependensi aplikasi) | Stack | Starter kit resmi kosong untuk Blade, Livewire, Tailwind; tanpa autentikasi atau UI tambahan. Snapshot `3ddad619637fbf5347bbd6583de9c2384ee2521c`. | 2026-12-15 |
| Composer | `laravel/framework` | Stack | Framework aplikasi Laravel. | 2026-12-15 |
| Composer | `livewire/livewire` | Stack | Komponen reaktif untuk antarmuka Blade. | 2026-12-15 |
| Composer | `laravel/tinker` | Tambahan | Shell Artisan interaktif untuk diagnosis lokal; tersedia dari starter kit resmi. | 2026-12-15 |
| Composer | `livewire/blaze` | Tambahan | Optimasi rendering komponen Livewire dari starter kit resmi; dipertahankan untuk pola daftar antrean berulang. | 2026-12-15 |
| Composer (dev) | `pestphp/pest`, `pestphp/pest-plugin-laravel` | Stack | Runner test dan integrasi Laravel yang diwajibkan. | 2026-12-15 |
| Composer (dev) | `laravel/pint`, `larastan/larastan` | Stack | Formatter dan analisis statis yang diwajibkan. | 2026-12-15 |
| Composer (dev) | `fakerphp/faker` | Tambahan | Membuat data fiktif untuk factory dan test; tersedia dari starter kit resmi. | 2026-12-15 |
| Composer (dev) | `mockery/mockery` | Tambahan | Membuat test double untuk pengujian terisolasi; tersedia dari starter kit resmi. | 2026-12-15 |
| Composer (dev) | `nunomaduro/collision` | Tambahan | Keluaran kesalahan CLI yang terbaca saat menjalankan test dan Artisan; tersedia dari starter kit resmi. | 2026-12-15 |
| npm | `vite`, `laravel-vite-plugin` | Stack | Build aset dan integrasi resmi Vite dengan Laravel. | 2026-12-15 |
| npm | `tailwindcss`, `@tailwindcss/vite` | Stack | Tailwind CSS 4 melalui plugin Vite. | 2026-12-15 |

Vite Plus dan alias paket `vite` ke `@voidzero-dev/vite-plus-core` dihapus pada 2026-12-15. Skrip `build` dan `dev` memakai Vite standar karena plugin resmi Laravel sudah menyediakan integrasi yang dibutuhkan. Paket opsional khusus integrasi Vite Plus (`@laravel/multiplex` dan deklarasi binary platform) juga dihapus; tidak diperlukan untuk build standar.

## 6. Lingkungan dan deployment

| Lingkungan | Keterangan |
|---|---|
| Lokal | `php artisan serve` atau Laravel Sail/Herd; MySQL lokal |
| Produksi | VPS Linux (disarankan lokasi server di Indonesia), Nginx, PHP-FPM 8.3+, MySQL 8, HTTPS (Let's Encrypt), Supervisor untuk queue worker, cron untuk scheduler |
| Pengembangan/CI | PHP 8.4, Composer, Node.js 22, MySQL 8 untuk migrasi dan profil test integrasi |

Langkah rilis:

1. Backup database. 2. Mode pemeliharaan (`php artisan down`) hanya di luar jam layanan. 3. Tarik kode, `composer install --no-dev --optimize-autoloader`, `npm ci && npm run build`. 4. `php artisan migrate --force`. 5. `php artisan optimize`. 6. `php artisan up`. 7. Uji asap (login, daftar, panggil, layar). 8. Rencana kembali: pulihkan backup dan versi kode sebelumnya.

Cutover klinik: pilot paralel dengan catatan manual, peluncuran di luar jam layanan, dan prosedur kembali ke manual.

## 6b. Backup

`mysqldump` terjadwal harian, dienkripsi, disimpan terpisah dari server utama, uji restore berkala. Kunci enkripsi cadangan tidak disimpan bersama berkas cadangan.

## 7. Observabilitas

Log terstruktur tanpa data pribadi, pemantauan ketersediaan sederhana (uptime check), dan halaman kesehatan `/up` bawaan Laravel.
