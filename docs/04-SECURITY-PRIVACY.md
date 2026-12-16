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
| Layar antrean | Endpoint JSON hanya berisi kode, poli, loket; kunci acak minimal 64 karakter pada pengaturan dibandingkan dengan `hash_equals`; admin dapat memutarnya |
| Pendaftaran online | Tidak mencari atau menautkan pasien lama. NIK yang sudah memiliki blind index tidak disimpan pada catatan baru, tanpa perbedaan pesan atau respons; catatan baru tetap dibuat dengan `verified_at=null` |
| Penggabungan duplikat | Petugas registrar/admin memeriksa langsung, memindahkan kunjungan lewat Action berotorisasi, memperbarui active key, dan mencatat audit tanpa nilai pribadi |
| Cache respons publik | Halaman tiket dan respons antrean memakai `no-store`; service worker tidak meng-cache HTML atau respons dinamis |
| Log | Tanpa data pribadi, tanpa token, tanpa kata sandi; rotasi log |
| Dependensi | `composer audit` dan `npm audit` pada CI; pembaruan berkala |
| Rahasia | Hanya di `.env` dan penyimpanan rahasia server; `.env` tidak di-commit; kunci diputar bila bocor |

## 4. Audit log

Peristiwa minimum: `auth.login`, `auth.logout`, `auth.failed`, `patient.created`, `patient.viewed`, `patient.updated`, `patient.deleted`, `patient.searched`, `patient.verified`, `patient.merged`, `visit.created`, `ticket.called`, `ticket.status_changed`, `ticket.auto_closed`, `report.exported`, `user.created`, `user.updated`, `user.role_changed`, `user.deactivated`, `settings.changed`.

Setiap entri berisi pengguna (boleh kosong untuk login gagal), aksi, objek, waktu, IP, dan user-agent. Metadata hanya berisi nama kolom yang diizinkan; kolom kata sandi, token, nilai pribadi, dan isi formulir tidak dicatat. Model menolak operasi update dan delete.

Header keamanan awal memakai CSP dengan `frame-ancestors 'none'`, `object-src 'none'`, dan sumber skrip/gaya lokal. Kompatibilitas Livewire/Alpine memerlukan `'unsafe-inline'` dan `'unsafe-eval'`; ini adalah kompromi CSP yang dicatat dan perlu ditinjau bila konfigurasi Livewire berubah. HSTS dikirim hanya ketika `APP_ENV=production`.

`/display?key=...` memuat kunci akses layar di URL. Referrer-Policy global `no-referrer` mencegah kunci dikirim ke tujuan lain melalui header Referer. Hal ini tidak menghapus kunci dari riwayat browser, tangkapan layar, atau access log reverse proxy/web server; konfigurasi server perlu menyamarkan parameter `key` bila pencatatan URL penuh diaktifkan. Respons JSON layar memakai `no-store` dan tidak memuat kunci di body.

Kunci blind index wajib disetel melalui `PATIENT_HASH_KEY` pada secret store server dan berbeda dari `APP_KEY`. Nilai ini tidak disediakan dalam repositori; rotasi kunci membutuhkan penghitungan ulang hash telepon/NIK dari data yang didekripsi dan HMAC `active_key` kunjungan aktif dalam proses pemeliharaan terkendali.

## 5. Retensi dan hak subjek data

- Kebijakan retensi ditetapkan bersama klinik. Implementasikan perintah terjadwal yang dapat dikonfigurasi untuk anonimisasi data lama.
- Sediakan prosedur untuk permintaan koreksi atau penghapusan data oleh admin, dengan audit.
- Tampilkan pemberitahuan privasi singkat saat pendaftaran dan catat `consent_at`.

## 6. Keamanan PWA

- Service worker tidak men-cache HTML atau respons yang memuat data pasien (lihat dokumen 05).
- Logout menghapus cache dinamis dan data lokal apa pun.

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
