# Changelog

Format mengikuti Keep a Changelog dan penomoran semantik.

## [Unreleased]

### Added
- Dokumen perencanaan awal (PRD, arsitektur, database, keamanan, PWA, pengujian, alur Git).
- Kerangka Laravel 13 dengan Livewire dan Tailwind, konfigurasi MySQL, locale Indonesia, serta zona waktu Asia/Jakarta.
- Halaman awal berbahasa Indonesia, konfigurasi Pest, Pint, Larastan, dan workflow CI.
- Profil Pest/MySQL terpisah dari SQLite bawaan, contoh konfigurasi lokal `.env.testing`, serta kebijakan PHP runtime 8.3 dan pengembangan 8.4.
- Workflow CI MySQL menguji rollback migrasi dan menjalankan migrasi ulang sebelum test.

### Changed
- Mengganti Vite Plus dengan Vite standar dan mencatat alasan paket langsung di dokumen arsitektur.
