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
| Pembatasan laju | Login, pendaftaran online, dan endpoint tiket dibatasi per IP dan per pengenal |
| Tiket publik | Tautan acak 40 karakter, kedaluwarsa pada akhir hari, hanya menampilkan kode, poli, status, dan jumlah antrean di depan |
| Layar antrean | Endpoint JSON hanya berisi kode, poli, loket; dilindungi kunci layar di pengaturan |
| Log | Tanpa data pribadi, tanpa token, tanpa kata sandi; rotasi log |
| Dependensi | `composer audit` dan `npm audit` pada CI; pembaruan berkala |
| Rahasia | Hanya di `.env` dan penyimpanan rahasia server; `.env` tidak di-commit; kunci diputar bila bocor |

## 4. Audit log

Peristiwa minimum: `auth.login`, `auth.logout`, `auth.failed`, `patient.created`, `patient.viewed`, `patient.updated`, `patient.deleted`, `patient.searched`, `visit.created`, `ticket.called`, `ticket.status_changed`, `report.exported`, `user.created`, `user.updated`, `user.role_changed`, `user.deactivated`, `settings.changed`.

Setiap entri berisi pengguna (boleh kosong untuk login gagal), aksi, objek, waktu, IP, dan user-agent. Metadata hanya berisi nama kolom yang diizinkan; kolom kata sandi, token, nilai pribadi, dan isi formulir tidak dicatat. Model menolak operasi update dan delete.

Header keamanan awal memakai CSP dengan `frame-ancestors 'none'`, `object-src 'none'`, dan sumber skrip/gaya lokal. Kompatibilitas Livewire/Alpine memerlukan `'unsafe-inline'` dan `'unsafe-eval'`; ini adalah kompromi CSP yang dicatat dan perlu ditinjau bila konfigurasi Livewire berubah. HSTS dikirim hanya ketika `APP_ENV=production`.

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
