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

Halaman master data memakai satu halaman Livewire dengan entitas dari daftar rute tetap dan memanggil Actions. Policy `MasterDataPolicy` membatasi akses ke admin aktif. Autentikasi sesi memakai API bawaan Laravel (`Auth::attempt`, guard session, `session()->regenerate()`, logout dan invalidasi sesi); dipilih karena starter kit kosong tidak menyediakan layar autentikasi dan API ini tidak memerlukan dependensi tambahan. Hash kata sandi memakai cast `hashed` Laravel. Tidak memakai Fortify karena tidak memerlukan alur autentikasi tambahan Fortify pada lingkup ini. Rujukan: [Authentication Laravel 13](https://laravel.com/docs/13.x/authentication), [Session Laravel 13](https://laravel.com/docs/13.x/session), dan [Rate Limiting Laravel 13](https://laravel.com/docs/13.x/rate-limiting).

Login dibatasi terpisah per surel dan alamat IP dengan kunci cache HMAC, tanpa menyimpan pengenal mentah di cache. Cookie sesi hanya `secure` saat produksi, selalu `http_only`, dan memakai `same_site=lax`. `AuditLogger` hanya menerima daftar nama kolom yang diizinkan untuk metadata; event audit tidak menyalin input formulir. `app:create-initial-admin` membuat akun admin pertama lewat prompt kata sandi tersembunyi saat `APP_ENV=production`. Seeder akun demo hanya berjalan pada `local` atau `testing`; kata sandi acak menjadi pilihan bawaan, sedangkan `DEMO_USER_PASSWORD` yang diisi eksplisit di `.env` mengganti kata sandi keempat akun demo saat seeder dijalankan. Variabel ini diabaikan di produksi dan tidak boleh disimpan ke repositori.

Policy dan Gate menerapkan matriks akses pada `docs/01-PRD.md`; Gate yang tidak terdaftar menolak akses. Halaman pengguna dan audit hanya untuk admin. Pengecualian CR-01 yang disetujui pemilik menjadikan `/` portal publik tanpa data pasien dan hanya berisi ubin tautan serta nama klinik opsional; petugas yang sudah login diarahkan ke `/dashboard`. Dashboard dan seluruh halaman operasional memerlukan autentikasi aktif dan otorisasi yang sama seperti sebelumnya. Header keamanan memasang CSP dan `frame-ancestors 'none'`. Livewire 4 memakai konfigurasi `csp_safe=true`, sehingga build CSP Alpine digunakan dan `'unsafe-eval'` tidak diperlukan sesuai [dokumentasi CSP Livewire](https://livewire.laravel.com/docs/4.x/csp). Vite lokal dipatok ke `127.0.0.1:5173` dengan port tetap agar alamat di `public/hot` cocok dengan sumber yang didukung CSP. CSP mengizinkan `localhost` dan `127.0.0.1` pada port Vite hanya dalam environment `local`; literal IPv6 `[::1]` tidak digunakan karena algoritma CSP saat ini tidak mencocokkan alamat IPv6 sebagai host-source ([spesifikasi CSP Level 3](https://www.w3.org/TR/CSP/#host-part-matching)). `'unsafe-inline'` masih diizinkan untuk skrip kios dan gaya Livewire; risiko serta langkah pengurangannya dicatat di `docs/04-SECURITY-PRIVACY.md`. HSTS hanya dikirim saat produksi.

PWA memakai manifest dan service worker tulisan tangan, tanpa plugin atau dependensi baru. Cache service worker hanya berisi `offline.html` dan ikon versi; navigasi memakai jaringan dan halaman statis prosedur manual menjadi fallback. Logout menghapus cache aplikasi. Pairing layar menggunakan token acak satu kali berumur 10 menit, menyimpan hash token dan hash cookie di `display_pairings`, lalu mengalihkan ke `/display`. Cookie kios berlaku 30 hari dan admin dapat mencabut seluruh pairing. Migrasi Prompt 6 menghapus pengaturan `display_access_key` lama; rute dengan `?key=` tidak lagi didukung. Rollback migrasi pemensiunan membuat ulang nilai placeholder acak yang nonaktif, bukan memulihkan kunci lama.

Pada 2026-12-17, `composer audit` menemukan advisori baru pada Guzzle dan komponen Symfony yang terkunci. Paket transitive diperbarui dalam batas constraint yang sudah ada (Guzzle 8.8.1, Symfony 8.2.2, dan `guzzlehttp/psr7` 3.6.2); paket langsung atau dependensi baru tidak ditambahkan. Audit ulang dicatat pada `docs/07-TESTING.md`.

Route inventory Pest memeriksa semua route Laravel. Public allow-list mencakup portal `/` yang minim data (CR-01), login, pendaftaran online, pairing kiosk, tiket bertoken, transport Livewire dan aset statis Livewire, health check, serta berkas statis `/offline.html`. Kiosk memakai middleware pairing. Endpoint upload sementara Livewire memerlukan autentikasi dan throttle sesuai [dokumentasi Livewire](https://livewire.laravel.com/docs/4.x/uploads); preview memakai URL bertanda tangan dan kedaluwarsa. Cookie pairing memakai API Laravel yang mengenkripsi dan menandatangani cookie lewat middleware bawaan ([dokumentasi respons Laravel 13](https://laravel.com/php/docs/responses)). Disk `local` tidak disajikan melalui route publik (`serve=false`), karena aplikasi belum memiliki kebutuhan berkas publik.

Perintah `patients:import-csv` membaca data bertahap tanpa paket CSV tambahan, menyimpan telepon/NIK melalui encrypted cast dan HMAC, mendeteksi duplikat, menyediakan dry-run, serta mencatat `patient.imported` tanpa nilai pribadi. Impor produksi memerlukan flag konfirmasi eksplisit. `app:benchmark-data` hanya berjalan pada `local`/`testing`, menggunakan identitas `Pasien Tolok Ukur`, dan tidak menghapus data lama. Kolom dan prosedur ada di `docs/03-DATABASE.md` serta `docs/07-TESTING.md`.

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

1. **Alokasi nomor antrean atomik.** Tabel `queue_counters` (poli_id, queue_date, last_number). Baris awal bernilai nol disiapkan idempoten tanpa memesan nomor. Dalam transaksi pendaftaran, baris dikunci dengan `lockForUpdate()`, dinaikkan, dan dipakai membuat tiket; jika pembuatan tiket gagal, kenaikan ikut di-rollback. `RegisterVisit` dan `IssueTicket` memakai transaksi yang sama. Batasan unik `(poli_id, queue_date, number)` menjadi pengaman kedua. Transaksi Laravel mencoba ulang hingga sepuluh kali bila deadlock pada alur pendaftaran/alokasi. `queue_date` berasal dari kolom tanggal layanan `visits.visit_date` yang ditafsirkan sebagai tanggal kalender lokal Asia/Jakarta; nilai tanggal tanpa zona waktu tidak dikonversi dari/ke UTC.
2. **Pembaruan layar antrean.** Awal: polling (Livewire `wire:poll` atau fetch berkala 3 sampai 5 detik) ke endpoint JSON tanpa data pribadi. Opsi pengembangan: Laravel Reverb bila diperlukan, dicatat sebagai keputusan baru sebelum diterapkan.
3. **Pencarian data terenkripsi.** Kolom NIK dan telepon terenkripsi; pencarian lewat kolom hash HMAC (blind index) dengan kunci terpisah dari kunci enkripsi bila memungkinkan.
3a. **Nomor pasien dan pencegahan kunjungan ganda.** Nomor pasien memakai awalan `P-` dengan 18 karakter acak dari generator Laravel dan indeks unik, bukan nomor urut ID. Kunjungan aktif menyimpan `active_key` HMAC dengan konteks khusus yang unik untuk pasien/poli/tanggal, menggunakan `PATIENT_HASH_KEY` stabil; rotasi kunci ini memerlukan penghitungan ulang hash pasien dan kunci kunjungan aktif. `cancelled_at` mengizinkan pendaftaran baru setelah pembatalan. Pemeriksaan dalam transaksi dilengkapi constraint database agar permintaan serentak tidak membuat kunjungan aktif ganda pada MySQL maupun SQLite.
4. **State machine.** Seluruh transisi status lewat satu kelas (`TicketStateMachine`) yang menolak transisi tidak sah. Dilarang mengubah `status` langsung dari komponen UI.
5. **Audit.** Pencatatan lewat `AuditLogger` yang dipanggil oleh Actions, bukan tersebar di controller.
6. **Waktu.** Simpan dalam UTC; tampilkan zona waktu Asia/Jakarta (WIB). Reset nomor harian berdasarkan tanggal lokal klinik.
6a. **Papan antrean operasional.** Livewire mengambil hanya kode dan kolom operasional tiket, nama poli, dan nama loket; relasi pasien dan token publik tidak diambil. Polling dimulai setiap lima detik saat elemen terlihat. Tombol dibatasi Policy per aksi. Seeder antrean memakai nama yang jelas fiktif dan hanya berjalan pada `local`/`testing`.
7. **Bootstrap antarmuka.** Kerangka memakai starter kit resmi Laravel [`laravel/blank-livewire-starter-kit`](https://laravel.com/docs/13.x/starter-kits) pada revisi `3ddad619637fbf5347bbd6583de9c2384ee2521c`. Kit kosong ini menyediakan Blade, Livewire 4, Tailwind CSS 4, dan Vite tanpa scaffold autentikasi atau Flux UI. Autentikasi sesi dan halaman login dibangun memakai API bawaan Laravel sesuai lingkup PRD.
8. **Pendaftaran online dan verifikasi.** Pendaftaran umum selalu membuat pasien dan kunjungan baru, tanpa pencarian berdasarkan NIK/telepon. Poli dikunci `lockForUpdate()` selama hitung kuota dan pembuatan tiket agar batas kuota tidak dilampaui oleh permintaan bersamaan. Jika blind index NIK sudah ada, data baru disimpan tanpa NIK dan proses tetap menghasilkan respons pendaftaran yang sama. Pasien tetap `verified_at=null` sampai registrar memeriksa di loket. Penggabungan duplikat dilakukan manual melalui Action berotorisasi; kunjungan dipindahkan dan kunci aktif dihitung ulang, serta benturan kunjungan aktif menolak seluruh transaksi.
9. **Layar dan tiket publik.** Layar `/display` memakai fetch browser empat detik; JSON dibangun dari allowlist `code`, `poli`, dan `counter`. Kunci layar 64 karakter disimpan pada `settings`, dibandingkan dengan `hash_equals`, dan dapat dibuat ulang admin. Karena kunci berada di query string, Referrer-Policy global adalah `no-referrer`; respons publik memakai `no-store`. Token tiket 40 karakter dicari hanya untuk tanggal WIB saat ini, sehingga tidak tersedia mulai pergantian tanggal. Allowlist tiket berisi kode, poli, status, jumlah antrean di depan, dan nama loket hanya saat status `called` atau `serving`.
10. **Laporan agregat.** Query laporan memakai agregat SQL di server dan indeks `(queue_date, poli_id, status)` yang sudah ada. Selisih tunggu dihitung dengan `TIMESTAMPDIFF` di MySQL dan `julianday` di SQLite; tidak ada tabel pasien yang di-join. Rata-rata hanya untuk status `serving`/`done`. Tingkat tidak hadir adalah `no_show / (done + no_show)`; status `cancelled`, `waiting`, `called`, dan `serving` dikecualikan dari rumus. Jumlah batal dan belum selesai tetap dilaporkan terpisah. Penyebut nol ditampilkan sebagai `Tidak tersedia`; laporan tanggal hari ini diberi label sementara. Rentang maksimum 92 hari. Median/persentil 90 tidak dibuat karena memerlukan cabang SQL/window yang berbeda untuk dukungan MySQL dan SQLite dan belum dibutuhkan acceptance.
11. **Dependensi tambahan Prompt 5.** Tidak ada paket baru per 2026-12-16. Rate limiting memakai facade Laravel 13 [`RateLimiter`](https://laravel.com/docs/13.x/rate-limiting); CSV memakai response `streamDownload` Laravel 13 dan agregasi memakai Query Builder `selectRaw` dengan ekspresi SQL statis per driver serta nilai tanggal terikat. Rujukan: [HTTP Responses Laravel 13](https://laravel.com/docs/13.x/responses) dan [Query Builder Laravel 13](https://laravel.com/docs/13.x/queries).
12. **Penutupan tiket hari sebelumnya.** Perintah `queue:close-previous-day` memilih hanya tiket `waiting`, `called`, dan `serving` pada tanggal layanan WIB kemarin. Tiket yang pernah dipanggil (`called_at` terisi atau status menunjukkan panggilan) menjadi `no_show`; yang belum pernah dipanggil menjadi `cancelled`. Setiap tiket dikunci dan ditutup dalam transaksi, lalu status diperiksa kembali agar pemanggilan berulang tidak menggandakan audit. `active_key` dikosongkan, pembatalan mengisi `cancelled_at`, dan audit `ticket.auto_closed` serta `ticket.status_changed` dicatat tanpa data pasien. Filter MySQL menggunakan kesamaan tanggal; SQLite memakai `date(queue_date) = ?` karena penyimpanan cast tanggal dalam database uji dapat menyertakan waktu `00:00:00`. Scheduler Laravel menjalankan perintah setiap hari pukul 00:10 WIB. Server harus menjalankan `php artisan schedule:work` di lokal atau satu entri cron `php artisan schedule:run` per menit di produksi. Penjadwalan memakai API Laravel 13 pada [dokumentasi Task Scheduling](https://laravel.com/docs/13.x/scheduling).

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

Tidak ada paket aplikasi baru untuk UI-1. Ikon SVG lokal memakai bentuk Lucide dengan lisensi ISC yang dicatat di `licenses/LUCIDE-ISC.txt`; tidak ada paket ikon atau request CDN. Referensi `shadcn-admin` hanya digunakan untuk arah visual, tanpa menyalin kode atau aset. Lighthouse CLI dipakai sementara dari npm cache pada 2026-12-18 untuk memenuhi pengukuran sebelum/sesudah pada `/login` dan dashboard. Ini alat QA satu kali, tidak ditambahkan ke `package.json` atau lockfile; Chrome sudah tersedia di perangkat uji.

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
