# Strategi Pengujian

## 1. Prinsip

Test ditulis bersamaan dengan kode. Aturan bisnis diuji sebagai unit test; alur dan otorisasi diuji sebagai feature test. Test yang membuktikan privasi (tidak ada data pribadi pada keluaran publik) wajib ada.

## 2. Jenis pengujian

| Jenis | Alat | Cakupan |
|---|---|---|
| Unit | Pest | State machine, alokasi nomor, perhitungan waktu tunggu, hash dan enkripsi |
| Feature | Pest + database uji | Alur pendaftaran, antrean, laporan, otorisasi per peran |
| Konkurensi | Pest + proses paralel | Alokasi nomor antrean serentak |
| Analisis statis | Larastan | Seluruh kode aplikasi |
| Gaya kode | Pint | Seluruh kode PHP |
| Keamanan dependensi | composer audit, npm audit | CI |
| PWA | Lighthouse, uji manual DevTools | Installable, offline, cache |
| Penerimaan | UAT dengan staf klinik | Alur nyata |

## 2a. Profil basis data lokal

`phpunit.xml` memakai SQLite in-memory sebagai profil cepat bawaan. `phpunit.mysql.xml` menjalankan suite Pest yang sama pada MySQL, untuk memeriksa perilaku migrasi dan query pada mesin basis data proyek. CI menggunakan profil MySQL tersebut.

Untuk menyiapkan profil lokal, buat database dan akun khusus pengujian pada MySQL 8. Jangan gunakan database klinik atau akun aplikasi:

```sql
CREATE DATABASE klinik_antrean_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'klinik_test'@'127.0.0.1' IDENTIFIED BY 'ganti-password-lokal';
GRANT ALL PRIVILEGES ON klinik_antrean_test.* TO 'klinik_test'@'127.0.0.1';
```

Salin `.env.testing.example` menjadi `.env.testing`, jalankan `php artisan key:generate --env=testing`, lalu sesuaikan host, port, nama database, pengguna, dan kata sandi lokal agar cocok dengan akun MySQL tadi. Kata sandi pada contoh hanya untuk setup lokal dan harus diganti. File `.env.testing` diabaikan Git. Jalankan migrasi dan test dengan profil berikut:

```bash
php artisan migrate --env=testing --seed --force
php artisan migrate:rollback --env=testing --force
php artisan migrate --env=testing --seed --force
php vendor/bin/pest --configuration=phpunit.mysql.xml
```

Perintah migrasi dan test diarahkan ke database khusus `klinik_antrean_test`. Rollback membatalkan batch terakhir; pada database uji baru, semua migrasi yang baru diterapkan berada dalam batch tersebut. CI menguji rollback lalu menjalankan migrasi dan seeding kembali sebelum test. Perilaku batch mengikuti [dokumentasi migrasi Laravel 13](https://laravel.com/docs/13.x/migrations). Profil MySQL mengatur `DB_CONNECTION=mysql`; nilai koneksi lain dibaca dari `.env.testing` atau variabel lingkungan proses. Profil SQLite bawaan tetap tersedia melalui `php artisan test`.

## 3. Test case penerimaan

| TC | Skenario | Hasil yang diharapkan | Kebutuhan |
|---|---|---|---|
| 01 | Login petugas valid | Dashboard sesuai peran | FR-01 |
| 02 | Registrar membuka halaman admin | 403 | NFR-01 |
| 03 | Daftarkan pasien baru | Data minimum tersimpan; kolom sensitif terenkripsi | FR-03 |
| 04 | 20 pendaftaran serentak pada poli sama | Nomor unik, berurutan, tanpa celah | FR-05 |
| 05 | Ubah status menjadi dipanggil | Layar menampilkan kode tanpa data pribadi | FR-06, FR-07 |
| 06 | Buka detail pasien | Satu entri audit tercatat | FR-09 |
| 07 | Pasien mendaftar online | Hanya melihat tiket sendiri; token kedaluwarsa akhir hari | FR-10, FR-11 |
| 08 | Laporan waktu tunggu | Rata-rata sesuai hitungan manual | FR-08 |
| 09 | Backup dan restore | Data pulih utuh | NFR-02 |
| 10 | Pilot paralel pada jam layanan | Tidak ada penundaan layanan | G-4 |
| 11 | Transisi status tidak sah | Ditolak, data tidak berubah | BR-03 |
| 12 | Offline pada PWA | Halaman prosedur manual, tanpa data pasien dari cache | NFR-06 |
| 13 | JSON layar publik | Hanya kode, poli, loket; kunci salah memberi 404 tanpa data pasien | FR-07 |
| 14 | Tiket publik | Token 40 karakter; token salah dan kedaluwarsa identik; tidak memuat nilai pasien | FR-11 |
| 15 | Pendaftaran online duplikat | Pasien baru tetap dibuat belum terverifikasi; pesan tidak mengungkap kecocokan NIK/telepon | FR-10 |
| 16 | Laporan dan CSV | Agregat manual benar, no-show/batal dikecualikan dari rata-rata, formula CSV dinetralkan | FR-08 |
| 17 | Verifikasi/gabung pasien | Hanya admin/registrar; audit tanpa nilai pribadi; benturan kunjungan aktif menggagalkan merge | FR-09, FR-10 |
| 18 | Allowlist endpoint publik | JSON layar dan halaman tiket diuji terpisah; loket tiket hanya terlihat saat dipanggil/dilayani | FR-07, FR-11, NFR-01 |
| 19 | Finalisasi dan laporan akhir hari | Penutupan tiket hari sebelumnya mengatur status, `active_key`, dan audit; rasio mengecualikan cancelled/belum selesai, penyebut nol tidak tersedia, hari ini sementara | FR-06, FR-08 |

## 4. Target kualitas

- Cakupan baris pada `app/Actions` dan `app/Services` sedikitnya 80 persen (ukur dan laporkan angka nyata).
- Seluruh test lulus pada CI sebelum merge.
- Larastan pada level yang disepakati dan dicatat; jangan diturunkan tanpa alasan.

## 5. Matriks keterlacakan

Setiap test diberi referensi ID kebutuhan pada nama atau deskripsinya (misalnya `FR-05`). Pada rilis, hasilkan tabel kebutuhan terhadap test yang menutupinya.

## 6. Catatan hasil

| Tanggal | Jenis | Hasil | Catatan |
|---|---|---|---|
| 2026-12-15 | Feature test (Pest) | Lulus | 2 test, 6 assertion; halaman awal, locale Indonesia, dan zona waktu Asia/Jakarta |
| 2026-12-15 | Migrasi dan seeding (SQLite) | Lulus | Pemeriksaan awal menggunakan SQLite in-memory |
| 2026-12-15 | Migrasi dan seeding (MySQL 8.4.3) | Lulus | `php artisan migrate --env=testing --seed --force` pada MySQL temporer terisolasi; tiga migrasi awal selesai dan seeder berjalan |
| 2026-12-15 | Rollback dan migrasi ulang (MySQL 8.4.3) | Lulus | `migrate:rollback` membatalkan tiga migrasi dan menyisakan 0 baris migrasi aktif; migrasi ulang mengembalikan ketiganya |
| 2026-12-15 | Feature test Pest (MySQL 8.4.3) | Lulus | `php vendor/bin/pest --configuration=phpunit.mysql.xml`; 2 test, 6 assertion |
| 2026-12-15 | Feature test Pest (SQLite) | Lulus | `php artisan test`; 2 test, 6 assertion |
| 2026-12-15 | Laravel Pint | Lulus | `php vendor/bin/pint --test` |
| 2026-12-15 | Larastan | Lulus | `php vendor/bin/phpstan analyse --no-progress`, tanpa error |
| 2026-12-15 | Build aset | Lulus | `npm run build` |
| 2026-12-15 | Audit dependensi | Lulus | `composer audit` dan `npm audit --audit-level=high`, tanpa advisori |
| 2026-12-15 | CI GitHub Actions | Menunggu remote | Workflow MySQL mencakup migrate, rollback, migrate ulang, dan Pest. Urutan yang sama lulus secara lokal; tidak ada remote Git atau GitHub CLI untuk memicu hosted run |
| 2026-12-15 | Feature test Pest (SQLite) | Lulus | 26 test, 314 assertion; mencakup autentikasi, throttle, otorisasi, pengguna, audit, cookie sesi, dan seed produksi |
| 2026-12-15 | Feature test Pest (MySQL 8.4.3) | Lulus | `vendor/bin/pest --configuration=phpunit.mysql.xml`; 26 test, 314 assertion |
| 2026-12-15 | Rollback seluruh migrasi (MySQL 8.4.3) | Lulus | `php artisan migrate:rollback --step=6 --env=testing --force` membatalkan seluruh enam migrasi; `migrate --seed` menerapkan ulang dan menjalankan seeder |
| 2026-12-15 | Pemeriksaan kode (SQLite) | Lulus | `composer ci:check`: Pint, Larastan tanpa error, 26 test dan 314 assertion |
| 2026-12-15 | Build dan audit dependensi | Lulus | `npm run build`, `composer audit`, `npm audit --audit-level=high`; tidak ditemukan advisori |
| 2026-12-16 | Migrasi, seeding, dan rollback (MySQL 8.4.3) | Lulus | `migrate --seed`, rollback seluruh delapan migrasi dengan `migrate:rollback --step=8`, migrasi dan seeding ulang; seeder dijalankan kembali tanpa duplikasi |
| 2026-12-16 | Feature test Pest (SQLite) | Lulus | `composer ci:check`: 45 test, 476 assertion; satu test konkurensi dilewati karena hanya dijalankan pada MySQL |
| 2026-12-16 | Feature test Pest (MySQL 8.4.3) | Lulus | `php vendor/bin/pest --configuration=phpunit.mysql.xml`; 46 test, 479 assertion termasuk pendaftaran serentak |
| 2026-12-16 | Pint dan Larastan | Lulus | `composer ci:check`; Pint dan Larastan tanpa error |
| 2026-12-16 | Build, server Vite, dan audit dependensi | Lulus | `npm run build`; aset JavaScript dev server merespons HTTP 200; `composer audit` dan `npm audit --audit-level=high` tanpa advisori |
| 2026-12-16 | Instalasi Composer lokal | Terbatas | Lockfile valid dan tidak ada paket yang berubah. `composer install` tertahan pada pembuatan autoload teroptimasi di Windows; `composer install --no-scripts --no-autoloader` dan `composer validate --no-check-publish` lulus. Tidak ada perubahan `composer.lock`. |
| 2026-12-16 | Feature test Pest (SQLite) | Lulus | `vendor/bin/pest --compact`; 104 test, 731 assertion. Dua test konkurensi lintas proses dilewati karena SQLite tidak menyediakan penguncian baris yang diuji. |
| 2026-12-16 | Feature test Pest (MySQL 8.4.3) | Lulus | `vendor/bin/pest --configuration=phpunit.mysql.xml --compact`; 106 test, 738 assertion, termasuk proses paralel untuk nomor antrean dan kunjungan. |
| 2026-12-16 | Rollback seluruh migrasi MySQL | Lulus | `php artisan migrate:rollback --env=testing --database=mysql --step=11 --force` membatalkan 11 migrasi; seluruh skema dipasang ulang dan seeder dijalankan dengan `php artisan migrate --env=testing --database=mysql --seed --force`. |
| 2026-12-16 | Pint, Larastan, dan build Vite | Lulus | `vendor/bin/pint --test`, `vendor/bin/phpstan analyse --no-progress`, dan `npm run build`. |
| 2026-12-16 | Audit dependensi | Lulus | `composer audit` dan `npm audit --audit-level=high`; tanpa advisori. Tidak ada dependensi baru pada Prompt 5. |
| 2026-12-16 | Feature test Pest (SQLite) | Lulus | `vendor/bin/pest --compact`; 107 test, 791 assertion. Dua test konkurensi MySQL dilewati pada SQLite. |
| 2026-12-16 | Feature test Pest (MySQL 8.4.3) | Lulus | `vendor/bin/pest --configuration=phpunit.mysql.xml --compact`; 109 test, 798 assertion, termasuk laporan, allowlist tiket, penutupan otomatis, dan scheduler. |
| 2026-12-16 | Pint, Larastan, build, dan audit dependensi | Lulus | `vendor/bin/pint --test`, `vendor/bin/phpstan analyse --no-progress`, `npm run build`, `composer audit`, dan `npm audit --audit-level=high`; tanpa error atau advisori. |

### Hasil Prompt 6 (2026-12-17)

#### Daftar periksa keamanan sebelum rilis

| Butir docs/04 bagian 8 | Hasil | Bukti dan batasan |
|---|---|---|
| Seluruh route sensitif memakai autentikasi dan policy | Lulus | `RouteSecurityInventoryTest` memeriksa semua route Laravel. Endpoint publik memiliki kontrol token, pairing, middleware, atau tanda tangan sesuai fungsi; aset offline diuji terpisah. |
| Test 403 untuk peran tanpa hak | Lulus | Feature test matriks otorisasi yang ada tetap lulus; test pairing memeriksa pembatasan admin. |
| Tidak ada data pribadi di layar publik, tiket, log, atau URL | Lulus | Test allow-list layar/tiket serta sentinel pasien lulus. URL kiosk akhir tidak mengandung token atau query key. Path pairing sementara adalah kredensial, bukan data pasien, dan berlaku sekali selama 10 menit. |
| Kolom sensitif terenkripsi di database | Lulus | Test pasien yang membaca nilai mentah database tetap lulus pada SQLite dan MySQL 8.4.3. |
| HTTPS dan header keamanan aktif | Tidak berlaku pada host lokal | Header CSP, HSTS produksi, Referrer-Policy, X-Content-Type-Options, dan frame protection diuji pada aplikasi. Lighthouse memakai `localhost` HTTP; TLS server dan HSTS melalui reverse proxy belum dapat diverifikasi sebelum deployment. |
| Backup dan restore teruji | Tidak berlaku pada lingkungan ini | Tidak ada layanan atau snapshot backup deployment yang tersedia. Uji prosedur backup/restore pada server staging dengan database terisolasi sebelum rilis; jangan memakai basis data klinik untuk latihan. |
| Composer dan npm audit | Lulus | `composer audit` dan `npm audit --audit-level=high` tidak menemukan advisori. |
| APP_DEBUG=false dan `.env` tidak masuk repositori | Tidak berlaku untuk konfigurasi produksi | `.env` diabaikan Git dan tidak terlacak; `.env.example` menetapkan `APP_DEBUG=false`. `.env` pengembangan lokal saat ini mengaktifkan debug; tidak ada konfigurasi server produksi untuk diperiksa. Pastikan `APP_DEBUG=false` pada secret store deployment. |

#### Lighthouse

Lighthouse dijalankan terhadap server lokal terisolasi dengan basis data SQLite sementara, `APP_ENV=production`, dan `APP_DEBUG=false`. Root `/` sekarang memerlukan login sehingga pengukuran root berakhir di `/login`. Tautan pairing sekali pakai mengalihkan kiosk ke `/display`; hasil URL final tidak menyimpan token atau query string.

| Halaman yang diminta | URL akhir yang diukur | Lighthouse | Performance | Accessibility | PWA / installable |
|---|---|---:|---:|---:|---|
| `/` (beranda terlindungi) | `/login` | 13.8.0 | 53 (run awal 93) | 92 | Kategori PWA tidak tersedia pada versi 13 |
| `/display` melalui pairing | `/display` | 13.8.0 | 100 | 100 | Kategori PWA tidak tersedia pada versi 13 |
| `/` (beranda terlindungi) | `/login` | 11.7.1 | 84 (run awal 87) | 90 | Skor kategori PWA 100; audit `installable-manifest` lulus |
| `/display` melalui pairing | `/display` | 11.7.1 | 100 | 100 | Skor kategori PWA 100; audit `installable-manifest` lulus |

Skor adalah angka hasil run lokal apa adanya, bukan target kualitas atau jaminan hasil pada perangkat klinik. Nilai Performance beranda berubah antara dua run lokal (93 lalu 53 pada versi 13.8.0, 87 lalu 84 pada versi 11.7.1); nilai terbaru dan nilai awal dicatat tanpa dirata-ratakan. Lighthouse 11.7.1 dipakai khusus untuk kategori PWA karena Lighthouse 13.8.0 sudah menghapus kategori tersebut. Run lokal membuktikan audit manifest, bukan pemasangan pada perangkat nyata. Sebelum rilis, jalankan Chrome Lighthouse pada domain HTTPS staging, lalu verifikasi pemasangan melalui menu browser.

#### Pemeriksaan PWA manual sebelum rilis

1. Buka `/` dan `/display` melalui domain staging HTTPS; cek tombol instalasi atau menu “Tambahkan ke layar utama”.
2. Pada DevTools > Application, pastikan manifest dan tiga ikon valid serta service worker berstatus aktif.
3. Periksa Cache Storage: hanya cache `klinik-pwa-v1` dengan `offline.html` dan tiga ikon yang boleh ada; tidak boleh ada halaman pasien, JSON, tiket, atau respons antrean.
4. Logout dan pastikan cache `klinik-pwa-*` hilang. Matikan jaringan, buka navigasi baru, pastikan prosedur manual tampil tanpa data pasien.
5. Pasangkan kiosk melalui tautan admin; pastikan URL berubah menjadi `/display`, cookie `klinik_display` memiliki HttpOnly/SameSite=Lax dan Secure di HTTPS, lalu uji cabut pairing.

Suite otomatis menguji allow-list cache dan tidak adanya operasi simpan respons dinamis. Pengujian lintas browser pada perangkat Android/iOS serta verifikasi offline nyata tetap bagian dari pemeriksaan staging.

| Tanggal | Jenis | Hasil | Catatan |
|---|---|---|---|
| 2026-12-17 | Pest SQLite | Lulus | 114 test, 867 assertion; dua test konkurensi khusus MySQL dilewati. |
| 2026-12-17 | Pest MySQL 8.4.3 (`phpunit.mysql.xml`) | Lulus | 116 test, 874 assertion pada instance MySQL sementara dengan datadir terisolasi, setelah patch dependency. |
| 2026-12-17 | Migrasi dan rollback MySQL 8.4.3 | Lulus | Seluruh 13 migrasi dan seed berjalan; dua migrasi Prompt 6 di-rollback bersama dalam batch terakhir lalu dipasang ulang dan seed diulang. |
| 2026-12-17 | Pint dan Larastan | Lulus | `vendor/bin/pint --test` dan `vendor/bin/phpstan analyse --no-progress`. |
| 2026-12-17 | Build, instalasi, dan audit | Parsial | `npm install`, `npm run build`, `composer validate --no-check-publish`, audit Composer dan npm lulus setelah pembaruan patch transitive. `composer install` dengan autoloader teroptimasi berjalan sangat lama di Windows; `composer update ... --no-scripts --no-autoloader` memasang 8 pembaruan, menulis lockfile, dan audit Composer bersih. `composer install --no-scripts --no-autoloader` memverifikasi lockfile dan tidak mengubah paket. Tidak ada paket langsung baru. |
| 2026-12-17 | Lighthouse Performance, Accessibility, PWA | Lulus pengukuran | Angka nyata dicatat pada tabel Lighthouse di atas. Pengukuran memakai localhost HTTP dan route `/` berakhir di login. |
| 2026-12-17 | Origin Vite dan CSP lokal | Lulus | Vite dipatok ke `127.0.0.1:5173`; `public/hot`, URL script/stylesheet HTML, dan respons HTTP 200 untuk client, CSS, serta JS diverifikasi setelah menjalankan Vite. Test header membuktikan CSP lokal mengizinkan IPv4 loopback untuk script, stylesheet, dan HMR, menolak literal IPv6, serta CSP produksi mengecualikan sumber development. Suite SQLite: 114 test, 872 assertion; dua test konkurensi MySQL dilewati. |
| 2026-12-17 | Pemeriksaan TLS, backup restore, produksi | Tidak berlaku | Lingkungan lokal tidak memiliki endpoint HTTPS staging, layanan backup, atau secret store produksi. Ikuti langkah manual sebelum rilis. |

### Peta test case UAT

ID berikut dipakai oleh skenario di `docs/10-UAT-SKENARIO.md`. Test otomatis membuktikan aturan aplikasi; pemeriksaan manual tetap diperlukan untuk aspek perangkat, pemulihan, dan waktu kerja.

| ID | Alur dan kebutuhan | Bukti otomatis / pelaksanaan |
|---|---|---|
| TC01 | Login, navigasi sesuai peran (FR-01) | `AuthenticationTest`, `HomePageTest` |
| TC02 | Penolakan akses administrasi tanpa peran admin (FR-02, FR-09) | `AuthorizationMatrixTest`, `MasterDataTest`, `UserManagementTest`, `AuditLogTest` |
| TC03 | Cari, daftarkan, buka detail pasien dan catat audit (FR-03, FR-04, FR-09) | `PatientsTest`, `VisitsTest` |
| TC04 | Pendaftaran serentak tanpa nomor ganda (BR-01, BR-02) | `ConcurrentQueueTicketAllocationTest`, `ConcurrentVisitRegistrationTest`; konkurensi proses nyata diuji pada MySQL |
| TC05 | Papan antrean, panggilan, dan layar publik tanpa identitas pasien (FR-05, FR-06, FR-07) | `QueueTicketTest`, `PublicEndpointsTest`, `DisplayPairingTest` |
| TC06 | Pembukaan detail pasien dan peninjauan audit (FR-03, FR-09) | `PatientsTest`, `AuditLogTest` |
| TC07 | Pendaftaran online dan tiket bertoken (FR-10, FR-11) | `OnlineRegistrationTest`, `PublicEndpointsTest` |
| TC08 | Laporan agregat dan ekspor (FR-08) | `DailyReportsTest` |
| TC09 | Backup dan pemulihan di basis data UAT terpisah (NFR-02) | Pemeriksaan manual saat staging tersedia; belum ada layanan backup yang bisa diuji pada lingkungan lokal |
| TC10 | Membandingkan alur simulasi kertas dan aplikasi (G-1, G-4) | Uji penerimaan manual dengan stopwatch pada simulasi; tidak dilakukan saat jam layanan nyata |
| TC11 | Penolakan transisi status atau tindakan peran yang tidak sah (BR-03, NFR-01) | `QueueTicketTest`, `AuthorizationMatrixTest` |
| TC12 | Prosedur manual saat offline (NFR-06) | `PwaAssetsTest` memeriksa aset dan strategi service worker; verifikasi jaringan mati tetap manual di perangkat UAT |

### Bukti kinerja NFR-03 dan aksesibilitas dasar (2026-12-17)

Pengukuran memakai Windows 11 Pro (10.0.26300), Intel Core i7-13620H generasi ke-13, RAM 15,7 GB, PHP CLI 8.5.12, Laravel 13.46.0, dan data sintetis fiktif 5.000 pasien serta 15.000 tiket selama 30 hari. Profil MySQL memakai MySQL 8.4.3 pada instance sementara terisolasi; profil SQLite memakai basis data in-memory. Test `tests/Performance/Nfr03ResponseTimeTest.php` melakukan satu pemanasan dan sepuluh sampel per alur. Angka adalah waktu pemrosesan request Laravel/Livewire di proses test, bukan pengukuran browser, jaringan, TLS, atau perangkat kiosk.

Reproduksi data: `php artisan app:benchmark-data --patients=5000 --tickets-per-day=500 --days=30` pada `APP_ENV=local` atau `testing`, setelah seeder master data. Jalankan pengukuran dengan `php vendor/bin/pest tests/Performance/Nfr03ResponseTimeTest.php --compact`; untuk MySQL gunakan `php vendor/bin/pest --configuration=phpunit.mysql.xml tests/Performance/Nfr03ResponseTimeTest.php --compact`. Data benchmark tidak dihapus otomatis.

| Alur | SQLite median / p90 (ms) | MySQL 8.4.3 median / p90 (ms) |
|---|---:|---:|
| Pencarian pasien | 11,685 / 12,473 | 37,050 / 38,930 |
| Papan antrean | 4,898 / 5,402 | 23,022 / 30,979 |
| Halaman `/display` | 1,610 / 1,836 | 5,856 / 8,547 |
| Halaman laporan harian | 6,001 / 6,675 | 26,896 / 30,267 |
| Agregasi laporan 30 hari | 16,976 / 17,756 | 225,438 / 234,670 |

Semua request aplikasi pada pengukuran lokal berada di bawah target 3 detik, tetapi NFR-03 belum dapat dinyatakan terverifikasi pada koneksi standar karena pengukuran ini tidak melalui browser atau jaringan. Ulangi pengukuran halaman utama dan `/display` di staging HTTPS pada perangkat serta koneksi yang mewakili pemakaian.

`EXPLAIN` laporan MySQL memilih `queue_ticket_number_unique` untuk pencarian tiket melalui poli dan rentang tanggal (`type=ref`); tabel poli hanya dua baris dan dibaca penuh. Indeks komposit pasien `(full_name, birth_date)` ditambahkan untuk pemeriksaan duplikat impor. Tidak ada indeks tambahan untuk laporan karena query memakai indeks yang tersedia dan p90 agregasi 30 hari tercatat 234,670 ms pada set ini.

Pemeriksaan statis Blade menemukan label formulir terhubung ke kontrol melalui `for`/`id`, urutan fokus mengikuti urutan dokumen, fokus keyboard terlihat, dan kontrol utama memakai tinggi minimum 44 px. Honeypot pendaftaran online dikeluarkan dari urutan tab. Halaman login sebelumnya memakai `autofocus` yang melewati tautan lewati ke konten; atribut itu dihapus dan test regresi ditambahkan. Pada layar antrean, teks putih di latar `#0f172a` memiliki rasio kontras terhitung 17,85:1; putih pada kartu `#1e293b` 14,63:1; dan tombol putih pada `#0f766e` 5,47:1. Ukuran kode antrean 40–80 px dan teks pendukung 20–32 px. Ini tinjauan kode dan kalkulasi warna, bukan audit aksesibilitas peramban atau uji pengguna.

| Tanggal | Jenis | Hasil | Catatan |
|---|---|---|---|
| 2026-12-17 | Suite Pest SQLite | Lulus | `php artisan test --compact`: 122 test, 936 assertion; dua test konkurensi khusus MySQL dilewati. |
| 2026-12-17 | Suite Pest MySQL 8.4.3 | Lulus | `php vendor/bin/pest --configuration=phpunit.mysql.xml --compact`: 124 test, 943 assertion. |
| 2026-12-17 | Test kinerja SQLite | Lulus | Lima pengukuran, masing-masing 10 sampel, pada 5.000 pasien dan 15.000 tiket sintetis. |
| 2026-12-17 | Test kinerja MySQL 8.4.3 | Lulus | Lima pengukuran, masing-masing 10 sampel; `EXPLAIN` memilih indeks `queue_ticket_number_unique` pada tabel tiket. |
| 2026-12-17 | Rollback migrasi impor MySQL 8.4.3 | Lulus | Migrasi ke-14 ditambahkan, `migrate:rollback --step=1` berhasil membatalkannya, lalu migrasi dan seeder berhasil dijalankan kembali. |
| 2026-12-17 | Tinjauan aksesibilitas kode | Lulus dengan batasan | Label, urutan fokus, ukuran kontrol, fokus keyboard, dan kontras warna ditinjau statis; tidak ada browser/screen reader audit atau sesi pengguna pada tugas ini. |
| 2026-12-18 | Suite UI-1 SQLite | Lulus | `php artisan test --compact`: 128 test lulus, 2 test konkurensi MySQL dilewati, 1.038 assertion; test ubin memastikan setiap tujuan dashboard dan menu seluler merespons untuk peran yang melihatnya. |
| 2026-12-18 | Suite UI-1 MySQL 8.4.3 | Lulus | `php vendor/bin/pest --configuration=phpunit.mysql.xml --compact`: 130 test, 1.045 assertion pada instance MySQL sementara dengan datadir dan port 45432 terisolasi. |
| 2026-12-18 | Pint, Larastan, build dan audit UI-1 | Lulus dengan batasan audit Composer | `vendor/bin/pint --test`, `vendor/bin/phpstan analyse --no-progress`, `npm run build`, `composer audit`, dan `npm audit --audit-level=high`. Audit npm bersih; audit Composer memakai cache paket lokal dan melaporkan nol advisori, sementara Packagist timeout saat mengambil indeks terbaru. |
| 2026-12-18 | Migrasi UI-1 | Tidak berlaku | UI-1 tidak menambah atau mengubah skema basis data. |

### Hasil UI-1: Lighthouse dan tangkapan layar (2026-12-18)

Lighthouse dijalankan sebelum dan sesudah perubahan pada Chrome desktop, viewport 1350 x 940, terhadap server lokal dengan basis data SQLite terisolasi. Versi Lighthouse 13.8.0 tidak menyediakan kategori PWA; kelayakan aset manifest tetap diperiksa oleh `PwaAssetsTest`. Sebelum perubahan, route `/` adalah dashboard lama; setelah keputusan CR-01 `/` menjadi portal publik dan dashboard berada di `/dashboard`, sehingga nilai dashboard sebelum/sesudah membandingkan alur dashboard dengan URL berbeda. Nilai berikut adalah skor nyata dan tidak dijadikan target perangkat klinik.

| Halaman | URL sebelum/sesudah | Performance sebelum/sesudah | Accessibility sebelum/sesudah | Lighthouse |
|---|---|---:|---:|---:|
| Login | `/login` / `/login` | 79 menjadi 100 | 87 menjadi 100 | 13.8.0 |
| Dashboard | `/` / `/dashboard` | 98 menjadi 100 | 94 menjadi 100 | 13.8.0 |

Lingkungan ukur: Windows 11 Pro 10.0.26300, Intel Core i7-13620H, RAM 16 GB (15,7 GiB), PHP CLI 8.5.12, Laravel 13.46.0, Google Chrome 159.0.8154.107. Pengukuran memakai `127.0.0.1` melalui HTTP, aset Vite lokal, dan data dashboard fiktif; tidak mengukur TLS, jaringan klinik, atau perangkat seluler nyata. Chrome/Lighthouse memakai preset desktop. Hasil run final setelah penambahan ubin akses cepat: login `/login` 100/100 dan dashboard `/dashboard` 100/100. Run sesudah pertama sebelum ubin mendapat 99/100 pada kedua halaman; nilai dicatat apa adanya dan tidak dirata-ratakan.

Tangkapan layar UI-1 awal portal dan dashboard pernah dibuat dengan Chromium DevTools Protocol pada viewport tepat 375 x 900, 768 x 900, dan 1280 x 900 dalam dua palet. Implementasi saat ini hanya memakai tema terang; berkas bertema gelap merupakan arsip, bukan UI aktif. Pemeriksaan tampilan produk memakai enam gambar terang di `docs/screenshots/ui-1/`. Pada viewport 375 px `document.documentElement.scrollWidth` sama dengan lebar viewport di portal dan dashboard (375 px). Sebuah percobaan awal menggunakan opsi screenshot Chrome menghasilkan viewport CSS 500 px walaupun gambar dipotong menjadi 375 px; gambar itu diganti dengan tangkapan DevTools yang mengatur viewport emulasi secara eksplisit.

Audit installability pada browser/perangkat nyata, pengujian screen reader, dan pengukuran di jaringan seluler masih perlu dilakukan sebelum rilis. Lighthouse localhost bukan bukti kinerja produksi.
