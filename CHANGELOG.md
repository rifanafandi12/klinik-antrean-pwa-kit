# Changelog

Format mengikuti Keep a Changelog dan penomoran semantik.

## [Unreleased]

### Added
- Login/logout Laravel, throttle per surel dan IP, pengelolaan akun dan kata sandi, Policy/Gate per peran, audit log append-only dengan filter, perintah admin pertama untuk produksi, serta header keamanan.
- Matriks akses awal di PRD dan kebijakan seed akun demo yang membatasi pembuatan akun ke `local` dan `testing`.
- Skema dan model master data poli, loket, dokter, jadwal dokter, pengaturan, enum peran, factory fiktif, serta seeder idempoten dengan akun contoh untuk setiap peran.
- CRUD master data Livewire berbahasa Indonesia dengan Policy admin, validasi, navigasi responsif dan aksesibel, serta akses sementara yang dibatasi pada local/testing sampai Prompt 2.
- Test enum peran, otorisasi, CRUD seluruh entitas, dan idempotensi seeder.
- Dokumen perencanaan awal (PRD, arsitektur, database, keamanan, PWA, pengujian, alur Git).
- Kerangka Laravel 13 dengan Livewire dan Tailwind, konfigurasi MySQL, locale Indonesia, serta zona waktu Asia/Jakarta.
- Halaman awal berbahasa Indonesia, konfigurasi Pest, Pint, Larastan, dan workflow CI.
- Profil Pest/MySQL terpisah dari SQLite bawaan, contoh konfigurasi lokal `.env.testing`, serta kebijakan PHP runtime 8.3 dan pengembangan 8.4.
- Workflow CI MySQL menguji rollback migrasi dan menjalankan migrasi ulang sebelum test.

### Changed
- Mengganti Vite Plus dengan Vite standar dan mencatat alasan paket langsung di dokumen arsitektur.
