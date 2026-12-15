# Catatan Pemakaian AI (Disclosure Log)

Mata kuliah mengharapkan pemakaian AI disertai catatan pengungkapan yang jujur. Catat setiap sesi yang menghasilkan kode atau dokumen bermakna. Bagian verifikasi diisi oleh pemilik proyek berdasarkan pemeriksaan yang benar-benar dilakukan.

## Aturan pengisian

1. Catat pada hari yang sama.
2. Tulis apa yang diminta, apa yang dihasilkan, dan keputusan Anda (dipakai, diubah, ditolak).
3. Tulis cara verifikasi nyata (menjalankan test, membaca kode, menghitung ulang) dan bukti (hash commit, nama test).
4. Jangan mengklaim persentase kontribusi yang tidak Anda ukur.

## Log

| No | Tanggal | Tool dan model | Prompt (ringkas) | Ringkasan output | Keputusan | Cara verifikasi | Bukti |
|---|---|---|---|---|---|---|---|
| 1 | 2026-12-15 | Codex (GPT-6) | Prompt 0: Bootstrap proyek | Kerangka Laravel 13 dengan starter kit Livewire kosong, konfigurasi MySQL, locale Indonesia, zona waktu Asia/Jakarta, CI, halaman awal, dan smoke test | Diimplementasikan untuk ditinjau; keputusan akhir pemilik belum dicatat | `php artisan test` (2 test, 6 assertion), Pint, Larastan, build aset, audit Composer/npm, migrasi SQLite in-memory | Commit bootstrap `12c63e8`; test `HomePageTest` |
| 2 | 2026-12-15 | Codex (GPT-6) | Penutupan Prompt 0: kebijakan dependensi, PHP, test dan rollback MySQL | Mengganti Vite Plus dengan Vite standar, menambahkan profil PHPUnit/Pest MySQL, mencatat starter kit resmi, dependensi langsung dan kebijakan PHP; migrasi, rollback dan test dijalankan pada MySQL lokal terisolasi | Perubahan diterapkan; menunggu tinjauan pemilik | Migrasi, rollback tiga migrasi, migrasi ulang, Pest MySQL (2 test, 6 assertion), Pest SQLite (2 test, 6 assertion), Pint, Larastan, build dan audit npm/Composer | Commit `d506733`, `83455f1`; test `HomePageTest`; profil `phpunit.mysql.xml` |
| 3 | 2026-12-15 | Codex (GPT-6) | Prompt 1: master data FR-02 dan FR-12 | Menambahkan migrasi dan rollback skema master data, enum/model/factory, seeder contoh satu akun per peran, CRUD Livewire dengan Policy dan pembatas sementara local/testing, serta test dan dokumentasi | Dikerjakan untuk ditinjau; keputusan akhir pemilik belum dicatat | Pest SQLite dan MySQL 8.4.3 (masing-masing 7 test, 75 assertion); rollback seluruh lima migrasi dan migrasi ulang di MySQL; `composer ci:check`; Pint; Larastan; `composer audit`; `npm audit`; `npm run build` | Cabang `feat/master-data`; commit fitur `578af87` |
| 4 | 2026-12-15 | Codex (GPT-6) | Prompt 2: autentikasi, otorisasi, manajemen pengguna, audit | Menambahkan autentikasi sesi Laravel, matriks Gate/Policy, CRUD pengguna, halaman audit append-only, seeder khusus nonproduksi, perintah admin pertama produksi, header keamanan, dan test | Dikerjakan untuk ditinjau; keputusan akhir pemilik belum dicatat | Pest SQLite dan MySQL 8.4.3 (masing-masing 26 test, 310 assertion); rollback dan migrasi ulang seluruh enam migrasi di MySQL; `composer ci:check`; build Vite; audit Composer/npm | Cabang `feat/auth-audit`; hash commit dicatat pada commit dokumentasi setelah commit fitur |

## Ringkasan akhir (diisi saat rilis)

- Bagian yang paling banyak dibantu AI:
- Bagian yang ditulis atau diubah signifikan oleh saya:
- Kesalahan AI yang saya temukan dan perbaiki:
- Pelajaran:
