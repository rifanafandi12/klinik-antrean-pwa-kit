# Prompt per Sprint untuk Codex

Setiap blok adalah prompt siap tempel. Jalankan berurutan, satu sprint per sesi. Pemetaan ke aktivitas WBS (A sampai Q) dan jadwal 16 minggu dari dokumen MPTI Tahap 1:

| Prompt | Aktivitas WBS | Perkiraan minggu |
|---|---|---|
| 0 Bootstrap | F | 3 sampai 4 |
| 1 Basis data dan master data | D, E (implementasi awal) | 3 sampai 4 |
| 2 Auth, peran, audit | G | 5 sampai 6 |
| 3 Pasien dan pendaftaran | H | 6 sampai 7 |
| 4 Antrean dan pemanggilan | I | 7 sampai 9 |
| 5 Layar antrean dan laporan | J | 9 sampai 10 |
| 6 Integrasi, keamanan, PWA | K | 10 sampai 11 |
| 7 UAT, perbaikan, migrasi data | L, M, N | 11 sampai 12 |
| 8 Rilis dan serah terima | O, P, Q | 13 sampai 14 |

Format umum setiap prompt: Tujuan, Baca dulu, Tugas, Kriteria penerimaan, Pengujian, Keluaran. Prompt selalu diawali kalimat: "Ikuti AGENTS.md. Sajikan rencana singkat sebelum menulis kode."

## Prompt 0: Bootstrap proyek

```text
Ikuti AGENTS.md. Sajikan rencana singkat sebelum menulis kode.

TUJUAN
Menyiapkan kerangka proyek Laravel 13 yang bersih, dapat dijalankan, dan siap CI.

BACA DULU
AGENTS.md, docs/02-ARCHITECTURE.md, docs/08-GIT-WORKFLOW.md.

TUGAS
1. Periksa dokumentasi resmi Laravel 13 untuk cara instalasi dan starter kit yang tersedia. Pilih opsi paling sederhana yang mendukung Blade + Livewire + Tailwind. Catat pilihan dan alasannya di docs/02-ARCHITECTURE.md.
2. Inisialisasi proyek, atur MySQL, zona waktu Asia/Jakarta, locale id, dan .env.example tanpa rahasia.
3. Pasang dan konfigurasikan Pest, Laravel Pint, dan Larastan.
4. Buat struktur direktori pada docs/02-ARCHITECTURE.md (kosong bila perlu, dengan .gitkeep).
5. Tambahkan GitHub Actions: instal dependensi, Pint (mode uji), Larastan, test, build aset.
6. Tambahkan CHANGELOG.md, PR template, dan .gitignore yang memastikan .env tidak ter-commit.
7. Buat halaman beranda sederhana berbahasa Indonesia sebagai uji asap.

KRITERIA PENERIMAAN
- `composer install`, `php artisan test`, Pint, dan Larastan berjalan lulus.
- Pipeline CI hijau.
- Tidak ada rahasia di repositori.

KELUARAN
Laporan sesuai format AGENTS.md bagian 8. Commit awal dengan Conventional Commits.
```

## Prompt 1: Basis data dan master data

```text
Ikuti AGENTS.md. Sajikan rencana singkat sebelum menulis kode.

TUJUAN
Mengimplementasikan skema database dan CRUD master data.

BACA DULU
docs/03-DATABASE.md, docs/01-PRD.md (FR-02, FR-12).

TUGAS
1. Buat migrasi, model, factory, dan enum sesuai docs/03-DATABASE.md untuk users (kolom role dan is_active), polis, counters, doctors, doctor_schedules, settings.
2. Buat seeder data fiktif yang jelas (poli contoh, loket, dokter contoh).
3. Bangun halaman admin untuk mengelola poli, loket, dokter, jadwal, dan pengaturan (Livewire), dengan validasi dan Policy.
4. Layout dasar aplikasi: navigasi berdasarkan peran, bahasa Indonesia, responsif, aksesibel.

KRITERIA PENERIMAAN
- Migrasi dapat dijalankan dari nol dan di-rollback.
- Hanya admin dapat mengakses halaman master data (test 403 untuk peran lain).

PENGUJIAN
Feature test CRUD dan otorisasi; unit test enum.

KELUARAN
Laporan sesuai format AGENTS.md bagian 8.
```

## Prompt 2: Autentikasi, peran, dan audit log

```text
Ikuti AGENTS.md. Sajikan rencana singkat sebelum menulis kode.

TUJUAN
Autentikasi yang aman, otorisasi berbasis peran, dan audit log (FR-01, FR-09).

BACA DULU
docs/04-SECURITY-PRIVACY.md bagian 3 dan 4.

TUGAS
1. Login dan logout dengan pembatasan percobaan dan pengamanan sesi.
2. Policy dan Gate untuk peran admin, registrar, nurse, manager.
3. Tabel audit_logs (append-only) dan layanan AuditLogger yang dipanggil dari Actions.
4. Catat peristiwa auth.login, auth.logout, auth.failed, user.role_changed.
5. Halaman admin untuk meninjau audit log (filter pengguna, aksi, tanggal), tanpa menampilkan data pribadi.
6. Header keamanan melalui middleware (CSP awal, HSTS untuk produksi, dan lainnya).

KRITERIA PENERIMAAN
- Pengguna nonaktif tidak dapat login.
- Setiap peran tidak berhak menerima 403 pada endpoint terlarang.
- Audit log tidak memuat kata sandi, token, atau data pribadi.

PENGUJIAN
Feature test login, pembatasan laju, otorisasi tiap peran, pencatatan audit.

KELUARAN
Laporan sesuai format AGENTS.md bagian 8.
```

## Prompt 3: Pasien dan pendaftaran kunjungan

```text
Ikuti AGENTS.md. Sajikan rencana singkat sebelum menulis kode.

TUJUAN
Manajemen data pasien dan pendaftaran kunjungan di loket (FR-03, FR-04).

BACA DULU
docs/01-PRD.md (BR-02, BR-08), docs/03-DATABASE.md (patients, visits), docs/04-SECURITY-PRIVACY.md.

TUGAS
1. Migrasi dan model patients dengan encrypted cast untuk phone dan nik, kolom hash HMAC (phone_hash, nik_hash), soft delete, dan pembuat patient_number.
2. Aksi CreatePatient, UpdatePatient, SearchPatients (nama, nomor pasien, NIK lewat hash), dengan audit patient.created, patient.updated, patient.viewed, patient.searched.
3. Komponen Livewire pencarian dan formulir pasien. Pendaftaran pasien lama maksimal tiga langkah.
4. Migrasi visits dan aksi RegisterVisit (belum menerbitkan nomor; hanya kerangka yang dipanggil Prompt 4).
5. Pemberitahuan privasi singkat dan pencatatan consent_at.

KRITERIA PENERIMAAN
- Isi kolom phone dan nik di database terenkripsi (buktikan dengan test yang membaca nilai mentah).
- Pencarian NIK bekerja lewat hash dan tidak memerlukan dekripsi massal.
- Setiap pembukaan detail pasien menghasilkan satu entri audit.
- Pasien tidak dapat memiliki dua antrean aktif pada poli dan tanggal sama (BR-02).

PENGUJIAN
Feature test, unit test hash dan enkripsi, test otorisasi.

KELUARAN
Laporan sesuai format AGENTS.md bagian 8.
```

## Prompt 4: Antrean dan pemanggilan

```text
Ikuti AGENTS.md. Sajikan rencana singkat sebelum menulis kode.

TUJUAN
Penerbitan nomor antrean atomik dan siklus status antrean (FR-05, FR-06).

BACA DULU
docs/01-PRD.md (BR-01, BR-03, BR-04, BR-05), docs/03-DATABASE.md (queue_tickets, queue_counters, bagian 3), docs/02-ARCHITECTURE.md bagian 4.

TUGAS
1. Migrasi queue_tickets dan queue_counters dengan batasan unik (poli_id, queue_date, number).
2. Layanan TicketNumberAllocator dengan transaksi, lockForUpdate, dan percobaan ulang deadlock.
3. Kelas TicketStateMachine yang menolak transisi tidak sah sesuai BR-03.
4. Aksi IssueTicket, CallTicket, RecallTicket (maks. 3 kali lalu no_show), StartServing, FinishTicket, CancelTicket, RestoreNoShow, masing-masing dengan audit dan pencatatan waktu.
5. Antarmuka petugas (registrar) dan perawat: daftar antrean per poli, tombol aksi sesuai peran dan status.
6. Pengaturan batas panggil ulang dan jam layanan dari tabel settings.

KRITERIA PENERIMAAN
- Dua puluh permintaan serentak pada poli yang sama menghasilkan nomor unik, berurutan, tanpa celah.
- Transisi tidak sah ditolak dan tidak mengubah data.
- Perawat tidak dapat membatalkan; registrar tidak dapat memanggil (sesuai peran).

PENGUJIAN
Unit test state machine (tabel transisi lengkap), test konkurensi alokasi nomor (proses paralel), feature test per peran.

KELUARAN
Laporan sesuai format AGENTS.md bagian 8, termasuk bukti hasil test konkurensi.
```

## Prompt 5: Layar antrean, tiket pasien, dan laporan

```text
Ikuti AGENTS.md. Sajikan rencana singkat sebelum menulis kode.

TUJUAN
Tampilan publik tanpa data pribadi dan laporan waktu tunggu (FR-07, FR-08, FR-10, FR-11).

BACA DULU
docs/01-PRD.md (BR-05, BR-06, BR-07), docs/04-SECURITY-PRIVACY.md, docs/05-PWA-SPEC.md bagian 5.

TUGAS
1. Endpoint JSON dan halaman /display: kode antrean, poli, loket; kunci layar; pembaruan berkala.
2. Pendaftaran online hari yang sama dengan kuota, batas jam, dan pembatasan laju; halaman tiket berbasis public_token yang kedaluwarsa akhir hari.
3. Laporan: rata-rata waktu tunggu per poli per hari, jumlah kunjungan, tingkat tidak hadir; ekspor CSV agregat tanpa data pribadi; akses manager dan admin.
4. Pastikan seluruh respons publik bebas dari nama, NIK, dan telepon.

KRITERIA PENERIMAAN
- Test mem-parse respons publik dan memastikan tidak ada bidang data pribadi.
- Rata-rata waktu tunggu pada data uji sesuai hitungan manual.
- Token tiket tidak dapat ditebak dan kedaluwarsa.

PENGUJIAN
Feature test endpoint publik, pembatasan laju, perhitungan laporan, otorisasi.

KELUARAN
Laporan sesuai format AGENTS.md bagian 8.
```

## Prompt 6: Integrasi, keamanan, dan PWA

```text
Ikuti AGENTS.md. Sajikan rencana singkat sebelum menulis kode.

TUJUAN
Menyatukan seluruh modul, mengeraskan keamanan, dan menerapkan PWA (NFR-01, NFR-05, NFR-06).

BACA DULU
docs/04-SECURITY-PRIVACY.md (seluruhnya), docs/05-PWA-SPEC.md (seluruhnya), docs/07-TESTING.md.

TUGAS
1. Terapkan manifest, ikon, service worker, dan offline.html sesuai docs/05-PWA-SPEC.md. Catat paket yang dipakai pada docs/02-ARCHITECTURE.md.
2. Pastikan service worker tidak men-cache HTML terautentikasi atau data pasien; hapus cache saat logout.
3. Jalankan daftar periksa pada docs/04-SECURITY-PRIVACY.md bagian 8 dan perbaiki temuan.
4. Tambahkan test regresi untuk seluruh kebutuhan FR dan NFR yang dapat diotomatisasi.
5. Jalankan Lighthouse (PWA, Performance, Accessibility) dan catat hasil nyata pada docs/07-TESTING.md.

KRITERIA PENERIMAAN
- Aplikasi dapat dipasang sebagai PWA; saat offline muncul halaman prosedur manual tanpa data pasien.
- Seluruh daftar periksa keamanan terpenuhi atau risiko dicatat.
- Seluruh test lulus.

KELUARAN
Laporan sesuai format AGENTS.md bagian 8, termasuk tabel hasil Lighthouse.
```

## Prompt 7: UAT, perbaikan, dan impor data awal

```text
Ikuti AGENTS.md. Sajikan rencana singkat sebelum menulis kode.

TUJUAN
Memperbaiki temuan UAT dan menyiapkan impor data pasien awal (UAT dan perbaikan bug, migrasi data).

BACA DULU
docs/07-TESTING.md, catatan UAT dari saya (akan saya tempel di bawah).

TUGAS
1. Triage temuan UAT menjadi: kritis, penting, kosmetik. Sajikan tabel sebelum mengerjakan.
2. Perbaiki temuan kritis dan penting dengan test regresi.
3. Buat perintah artisan impor CSV pasien awal: validasi, deteksi duplikat (nama + tanggal lahir, NIK hash), mode dry-run, laporan baris gagal tanpa menampilkan data pribadi di log.
4. Tambahkan audit untuk impor.

KRITERIA PENERIMAAN
- Dry-run tidak mengubah data. Impor dapat diulang tanpa duplikasi.
- Seluruh temuan kritis tertutup.

KELUARAN
Laporan sesuai format AGENTS.md bagian 8.
```

## Prompt 8: Rilis dan serah terima

```text
Ikuti AGENTS.md. Sajikan rencana singkat sebelum menulis kode.

TUJUAN
Menyiapkan rilis produksi dan dokumentasi serah terima (pelatihan, pilot paralel, go-live, dokumentasi).

BACA DULU
docs/02-ARCHITECTURE.md bagian 6, docs/04-SECURITY-PRIVACY.md bagian 8.

TUGAS
1. Skrip dan panduan deployment (Nginx, PHP-FPM, Supervisor, cron, HTTPS, backup terenkripsi, uji restore).
2. Panduan pengguna singkat berbahasa Indonesia per peran (satu halaman per peran) dan panduan prosedur manual cadangan.
3. Daftar periksa peluncuran di luar jam layanan beserta rencana kembali ke manual.
4. Lengkapi README.md, CHANGELOG.md, dan tandai rilis v1.0.0.
5. Rapikan docs/09-AI-USAGE-LOG.md.

KRITERIA PENERIMAAN
- Instalasi dari nol di server bersih mengikuti panduan berhasil.
- Restore backup teruji dan hasilnya dicatat.

KELUARAN
Laporan sesuai format AGENTS.md bagian 8.
```
