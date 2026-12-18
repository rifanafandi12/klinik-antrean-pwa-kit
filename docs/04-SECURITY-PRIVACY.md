# Keamanan dan Privasi

Dokumen ini menjabarkan kontrol yang diterapkan. Ini bukan klaim kepatuhan hukum. Acuan yang perlu dikonfirmasi bersama klinik dan dosen: UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi dan Permenkes No. 24 Tahun 2022 tentang Rekam Medis.

## 1. Klasifikasi data

| Data | Klasifikasi | Perlakuan |
|---|---|---|
| Nama, tanggal lahir | Pribadi | Akses berperan, audit |
| Telepon, NIK | Pribadi sensitif | Enkripsi kolom, hash untuk pencarian, audit |
| Kode antrean, status, waktu | Operasional | Boleh ditampilkan di layar publik (tanpa identitas) |
| Data medis klinis | Tidak disimpan | Di luar lingkup |

## 2. Prinsip

1. Minimisasi data: hanya yang diperlukan untuk pendaftaran dan antrean.
2. Akses paling sedikit: peran menentukan akses; default tolak.
3. Keterlacakan: setiap akses data pasien tercatat.
4. Pertahanan berlapis: validasi, otorisasi, enkripsi, pembatasan laju, header keamanan.

## 3. Kontrol teknis

| Area | Kontrol |
|---|---|
| Autentikasi | API autentikasi sesi bawaan Laravel (`Auth::attempt`), kata sandi di-hash oleh cast `hashed` Laravel, minimum 12 karakter, pembatasan percobaan per surel dan IP, cookie `secure` di produksi, `http_only`, `same_site=lax`, regenerasi sesi saat login |
| Otorisasi | Policy dan Gate untuk setiap model dan aksi; test yang membuktikan 403 untuk peran tidak berhak |
| Enkripsi data | Encrypted cast untuk telepon dan NIK; blind index HMAC dengan `PATIENT_HASH_KEY` terpisah dari `APP_KEY`; TLS untuk seluruh lalu lintas; backup terenkripsi |
| Input | Form Request, validasi ketat, mass assignment dilindungi (`$fillable`), escape keluaran Blade |
| Serangan umum | CSRF aktif, Eloquent berparameter (cegah SQL injection), CSP dan header keamanan (HSTS, X-Content-Type-Options, Referrer-Policy, frame-ancestors) |
| Pembatasan laju | Login dibatasi per surel dan IP; pendaftaran online per IP dan HMAC telepon; tiket per IP (60/menit) dan HMAC token (10/menit) |
| Tiket publik | Token acak 40 karakter, hanya berlaku pada tanggal layanan WIB, pembatasan laju, `Cache-Control: no-store`; allowlist berisi kode, poli, status, dan jumlah antrean di depan; nama loket hanya saat status dipanggil atau dilayani |
| Layar antrean | Endpoint JSON hanya berisi kode, poli, loket; pairing sekali pakai 10 menit; cookie HttpOnly, SameSite=Lax, Secure di produksi, hash cookie tersimpan di basis data; admin dapat mencabut seluruh pairing |
| Pendaftaran online | Tidak mencari atau menautkan pasien lama. NIK yang sudah memiliki blind index tidak disimpan pada catatan baru, tanpa perbedaan pesan atau respons; catatan baru tetap dibuat dengan `verified_at=null` |
| Impor CSV pasien | Hanya perintah Artisan; dry-run tanpa perubahan; keluaran hanya nomor baris dan alasan generik; data sensitif tetap melalui encrypted cast dan HMAC; audit `patient.imported` tanpa metadata pribadi; production memerlukan flag `--i-understand-production`; hapus berkas asli setelah hasil diverifikasi |
| Penggabungan duplikat | Petugas registrar/admin memeriksa langsung, memindahkan kunjungan lewat Action berotorisasi, memperbarui active key, dan mencatat audit tanpa nilai pribadi |
| Cache respons publik | Halaman tiket dan respons antrean memakai `no-store`; service worker tidak meng-cache HTML atau respons dinamis |
| Log | Tanpa data pribadi, tanpa token, tanpa kata sandi; rotasi log |
| Dependensi | `composer audit` dan `npm audit` pada CI; pembaruan berkala |
| Rahasia | Hanya di `.env` dan penyimpanan rahasia server; `.env` tidak di-commit; kunci diputar bila bocor |

## 4. Audit log

Peristiwa minimum: `auth.login`, `auth.logout`, `auth.failed`, `patient.created`, `patient.viewed`, `patient.updated`, `patient.deleted`, `patient.searched`, `patient.verified`, `patient.merged`, `visit.created`, `ticket.called`, `ticket.status_changed`, `ticket.auto_closed`, `report.exported`, `user.created`, `user.updated`, `user.role_changed`, `user.deactivated`, `settings.changed`, `display.pairing_created`, `display.pairings_revoked`.

Setiap entri berisi pengguna (boleh kosong untuk login gagal), aksi, objek, waktu, IP, dan user-agent. Metadata hanya berisi nama kolom yang diizinkan; kolom kata sandi, token, nilai pribadi, dan isi formulir tidak dicatat. Model menolak operasi update dan delete.

Livewire 4 dikonfigurasi memakai build CSP-safe (`livewire.csp_safe=true`) yang menggunakan evaluator CSP Alpine. Header `script-src` tidak menyertakan `'unsafe-eval'`. `'unsafe-inline'` tetap diizinkan karena skrip kiosk saat ini ditulis di halaman `/display` dan Livewire menyisipkan gaya runtime. Izin inline memperlemah perlindungan CSP terhadap injeksi skrip; semua nilai dinamis tetap di-escape, halaman sensitif memakai `no-store`, dan kode inline harus dipindah ke aset eksternal/nonce sebelum kebijakan diperketat. Tinjau kembali bila markup atau versi Livewire berubah. `frame-ancestors 'none'`, `object-src 'none'`, `X-Content-Type-Options`, dan `Referrer-Policy: no-referrer` dipasang. HSTS dikirim hanya ketika `APP_ENV=production`; TLS tetap harus dikonfigurasi di proxy/server deployment.

Kunci layar permanen tidak lagi diterima di query URL dan pengaturan lama dihapus melalui migrasi. Admin membuat tautan `/display/pair/{token}` yang berlaku 10 menit dan hanya dapat digunakan sekali. Token pairing adalah rahasia sementara dalam path URL; `Referrer-Policy: no-referrer`, respons `no-store`, masa berlaku pendek, penggunaan sekali, dan pengalihan langsung membatasi paparannya. Browser kiosk tetap dapat menyimpan entri riwayat dan access log proxy/web server dapat merekam path token. Deployment wajib meredaksi path token pairing pada access log serta menghapus riwayat perangkat setelah pairing. Jangan membagikan tautan melalui saluran publik.

Cookie pairing bernilai acak, dienkripsi dan ditandatangani oleh middleware cookie Laravel, HttpOnly, SameSite=Lax, Secure di produksi, berlingkup `/display`, dan berlaku 30 hari. Basis data hanya menyimpan hash cookie. Admin dapat mencabut semua pairing; audit mencatat kejadian tanpa token atau cookie. Respons display dan JSON tidak di-cache.

Public allow-list route diuji melalui `RouteSecurityInventoryTest`: login, pendaftaran online, pairing satu kali, layar yang membutuhkan cookie pairing, tiket bertoken, endpoint transport Livewire, aset frontend Livewire, dan health check. Berkas `/offline.html` adalah aset statis dan diuji terpisah. Route baru tanpa autentikasi harus dimasukkan ke allow-list dengan alasan keamanan atau build gagal. Route penyajian berkas disk lokal Laravel dinonaktifkan karena belum digunakan.

Pengecualian akses CR-01: `GET /` adalah portal publik statis yang hanya berisi tautan ke pendaftaran, akses tiket yang sudah memiliki token, masuk petugas, dan nama klinik bila disetel. Portal tidak menampilkan statistik, daftar, identitas atau nomor pasien, audit, dan tidak menjalankan operasi. Sesi aktif diarahkan server-side ke `/dashboard`. Dashboard dan semua halaman operasional tetap berada di balik middleware `auth`/`active` dan otorisasi Gate/Policy yang sudah berlaku. Inventaris route memasukkan `public.home` secara eksplisit dan test memeriksa allow-list isi portal.

Kunci blind index wajib disetel melalui `PATIENT_HASH_KEY` pada secret store server dan berbeda dari `APP_KEY`. Nilai ini tidak disediakan dalam repositori; rotasi kunci membutuhkan penghitungan ulang hash telepon/NIK dari data yang didekripsi dan HMAC `active_key` kunjungan aktif dalam proses pemeliharaan terkendali.

## 5. Retensi dan hak subjek data

- Kebijakan retensi ditetapkan bersama klinik. Implementasikan perintah terjadwal yang dapat dikonfigurasi untuk anonimisasi data lama.
- Sediakan prosedur untuk permintaan koreksi atau penghapusan data oleh admin, dengan audit.
- Tampilkan pemberitahuan privasi singkat saat pendaftaran dan catat `consent_at`.

## 6. Keamanan PWA

- Service worker hanya men-cache `offline.html` dan ikon; halaman, HTML, JSON, tiket, serta data pasien tidak pernah disimpan (lihat dokumen 05).
- Logout menghapus seluruh cache bernama `klinik-pwa-*`; service worker mengembalikan halaman prosedur statis tanpa cache bila kemudian offline.
- Halaman offline berisi prosedur manual tanpa data pasien. Pairing kiosk tidak membolehkan aplikasi bekerja offline.

## 7. Insiden

1. Hentikan akses yang terdampak (nonaktifkan akun, putar kunci). 2. Simpan bukti (log, audit). 3. Nilai cakupan data. 4. Beri tahu pimpinan klinik. 5. Perbaiki dan tambahkan test. 6. Dokumentasikan pelajaran.

## 8. Daftar periksa sebelum rilis

- [ ] Seluruh route sensitif berada di balik autentikasi dan policy
- [ ] Test 403 untuk setiap peran tidak berhak lulus
- [ ] Tidak ada data pribadi pada layar publik, tiket, log, atau URL
- [ ] Kolom sensitif terenkripsi di database (periksa langsung)
- [ ] HTTPS dan header keamanan aktif
- [ ] Backup dan restore teruji
- [ ] `composer audit` dan `npm audit` bersih atau risiko tercatat
- [ ] `APP_DEBUG=false`, `.env` tidak ada di repositori
