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
| 4 | 2026-12-15 | Codex (GPT-6) | Prompt 2: autentikasi, otorisasi, manajemen pengguna, audit | Menambahkan autentikasi sesi Laravel, matriks Gate/Policy, CRUD pengguna, halaman audit append-only, seeder khusus nonproduksi, perintah admin pertama produksi, header keamanan, dan test | Dikerjakan untuk ditinjau; keputusan akhir pemilik belum dicatat | Pest SQLite dan MySQL 8.4.3 (masing-masing 26 test, 314 assertion); rollback dan migrasi ulang seluruh enam migrasi di MySQL; `composer ci:check`; build Vite; audit Composer/npm | Cabang `feat/auth-audit`; commit fitur `6d3706e`, koreksi audit aktivasi akun `f278167` |
| 5 | 2026-12-16 | Codex (GPT-6) | Prompt 3: data pasien dan pendaftaran kunjungan FR-03/FR-04 | Menambahkan penyimpanan terenkripsi dan blind index, pencarian pasien terbatas dan tersamarkan, halaman detail/formulir, consent, audit, akses berbasis peran, pencegahan kunjungan ganda lintas DB, serta test dan dokumentasi | Dikerjakan untuk ditinjau; keputusan akhir pemilik belum dicatat | SQLite 45 test/476 assertion; MySQL 8.4.3 46 test/479 assertion termasuk konkurensi; rollback delapan migrasi; `composer ci:check`; build dan audit dependensi | Cabang `feat/patients-visits`; commit fitur `46a7723` |
| 6 | 2026-12-16 | Codex (GPT-6) | Prompt 4: alokasi dan siklus antrean FR-05/FR-06 | Menambahkan skema antrean, allocator dengan row lock dan retry deadlock, state machine, aksi siklus tiket, papan Livewire minim data, integrasi pendaftaran, pengaturan panggil ulang, seeder demo lokal/testing, matriks akses dan dokumentasi | Dikerjakan untuk ditinjau; keputusan akhir pemilik belum dicatat | SQLite: `composer ci:check` (90 test lulus, 2 test konkurensi dilewati, 603 assertion); MySQL 8.4.3: profil `phpunit.mysql.xml` (92 test, 610 assertion); 20 proses menghasilkan nomor 1–20; midnight WIB; seluruh migrasi di-rollback dan dijalankan ulang dengan seed; Pint, Larastan, build Vite, `composer audit`, `npm audit` | Cabang `feat/queue`; commit fitur `01de694` |
| 7 | 2026-12-16 | Codex (GPT-6) | Prompt 5: layar/tiket publik, pendaftaran online, dan laporan FR-07/08/10/11 | Menambahkan tampilan publik minimal dengan kunci layar dan token tiket WIB, pendaftaran online tanpa pencocokan pasien, kuota/rate limit, verifikasi/gabung manual, laporan agregat dan CSV, serta test dan dokumentasi. Test juga memeriksa nilai pribadi pada seluruh respons halaman galat publik. | Dikerjakan untuk ditinjau; pemilik menetapkan kontrak tiket sesuai Prompt 5 dan docs/04; tingkat tidak hadir memakai no-show dibagi kunjungan selain cancelled | SQLite 104 test/731 assertion; MySQL 8.4.3 106 test/738 assertion; rollback dan migrasi ulang seluruh 11 migrasi; Pint, Larastan, Vite build, audit Composer/npm lulus | Cabang `feat/public-reports`; commit fitur `ac73bb9`, test privasi `0c5ae93` |

| 8 | 2026-12-16 | Codex (GPT-6) | Koreksi sebelum Prompt 6: allowlist tiket publik, laporan final, dan penutupan antrean hari sebelumnya | Mengubah kontrak privasi AGENTS.md, menampilkan nama loket tiket hanya saat dipanggil/dilayani, mengganti penyebut no-show, melaporkan jumlah selesai/batal/belum selesai dan penanda sementara, serta menutup tiket kemarin lewat command terjadwal dengan audit | Diterapkan mengikuti aturan dan rumus yang ditetapkan pemilik | SQLite 107 test/791 assertion (2 test konkurensi dilewati); MySQL 8.4.3 109 test/798 assertion; Pint, Larastan, build Vite, audit Composer/npm lulus; `schedule:list` diverifikasi di test | Cabang `feat/public-reports`; commit `e45bcc9` |

## Ringkasan akhir (diisi saat rilis)

- Bagian yang paling banyak dibantu AI:
- Bagian yang ditulis atau diubah signifikan oleh saya:
- Kesalahan AI yang saya temukan dan perbaiki:
- Pelajaran:
