# PRD: Sistem Pendaftaran dan Antrean Pasien Klinik Pratama

Versi 1.0. Diturunkan dari dokumen MPTI Tahap 1 kasus K3.

## 1. Ringkasan

Klinik pratama di Medan masih mendaftarkan pasien dan mengatur antrean secara manual sehingga waktu tunggu tidak terkendali. Sistem web progresif (PWA) ini menyediakan pendaftaran, nomor antrean otomatis per poli, pemanggilan, layar antrean, dan laporan waktu tunggu.

## 2. Tujuan dan indikator keberhasilan

| Kode | Tujuan | Indikator |
|---|---|---|
| G-1 | Menurunkan waktu tunggu | Rata-rata waktu dari pendaftaran sampai dipanggil turun sedikitnya 30 persen dari baseline hasil observasi |
| G-2 | Menghilangkan nomor ganda | Nol nomor antrean ganda pada satu poli per hari |
| G-3 | Menjaga privasi | Nol insiden kebocoran; seluruh akses data pasien tercatat di audit log |
| G-4 | Tidak mengganggu layanan | Nol jam layanan terhenti akibat peluncuran |

## 3. Aktor

| Aktor | Peran |
|---|---|
| Admin | Mengelola pengguna, poli, loket, jadwal dokter, pengaturan |
| Petugas pendaftaran | Mencari atau mendaftarkan pasien, membuat kunjungan, membatalkan antrean |
| Perawat/bidan | Memanggil pasien, mengubah status antrean |
| Pimpinan | Melihat laporan (hanya baca) |
| Pasien | Mendaftar online dan melihat status tiket sendiri |
| Layar antrean | Perangkat tampilan publik (tanpa login pengguna) |

## 4. Ruang lingkup

Dalam lingkup: login dan peran, data pasien minimum, data poli dan jadwal dokter, pendaftaran kunjungan (loket dan online), nomor antrean otomatis, pemanggilan dan status, layar antrean, laporan, audit log, PWA.

Di luar lingkup: rekam medis elektronik, kasir dan penagihan, integrasi BPJS/SATUSEHAT, stok obat, aplikasi mobile native, notifikasi WhatsApp berbayar, telemedisin.

## 5. Kebutuhan fungsional

| ID | Kebutuhan | Prioritas |
|---|---|---|
| FR-01 | Login, logout, dan manajemen pengguna berperan (admin, registrar, nurse, manager) | Must |
| FR-02 | Kelola poli, loket, dan jadwal dokter | Must |
| FR-03 | Kelola data pasien (tambah, ubah, cari berdasarkan nama, nomor pasien, atau NIK) | Must |
| FR-04 | Daftarkan kunjungan di loket untuk poli dan tanggal tertentu | Must |
| FR-05 | Terbitkan nomor antrean unik per poli per hari secara atomik | Must |
| FR-06 | Pemanggilan pasien dan perubahan status (lihat state machine pada bagian 7) | Must |
| FR-07 | Layar antrean publik: kode antrean, poli, loket; pembaruan otomatis | Must |
| FR-08 | Laporan: waktu tunggu rata-rata per poli per hari, jumlah kunjungan, tingkat tidak hadir dan pembatalan; ekspor CSV agregat | Must |
| FR-09 | Audit log akses dan perubahan data pasien; halaman tinjau untuk admin | Must |
| FR-10 | Pendaftaran online mandiri untuk hari yang sama dengan kuota per poli; pasien baru belum terverifikasi sampai diperiksa di loket | Should |
| FR-11 | Halaman tiket pasien melalui tautan acak yang kedaluwarsa pada akhir hari layanan | Should |
| FR-12 | Pengaturan: jam layanan, kuota harian, batas panggil ulang, batas waktu pendaftaran online | Should |
| FR-13 | Prioritas antrean (lansia, ibu hamil) | Could |

## 6. Kebutuhan non-fungsional

| ID | Kebutuhan |
|---|---|
| NFR-01 | Privasi: data minimum, enkripsi kolom sensitif, akses berbasis peran, audit log (lihat dokumen 04) |
| NFR-02 | Ketersediaan selama jam layanan; backup harian terenkripsi dan prosedur restore teruji |
| NFR-03 | Kinerja: halaman utama dan layar antrean termuat kurang dari 3 detik pada koneksi standar (target) |
| NFR-04 | Kegunaan: antarmuka Bahasa Indonesia, pendaftaran pasien lama dalam tiga langkah atau kurang |
| NFR-05 | Responsif pada tablet dan ponsel; dapat dipasang sebagai PWA |
| NFR-06 | Ketahanan: prosedur manual cadangan terdokumentasi bila sistem atau internet terganggu |
| NFR-07 | Aksesibilitas dasar: kontras memadai, navigasi keyboard, label formulir |
| NFR-08 | Keterpeliharaan: test otomatis, Pint, Larastan, dokumentasi terbarui |

### Matriks akses peran

Seluruh akses ditolak secara default. Admin aktif memiliki akses operasional ke seluruh fitur aplikasi. Pengguna nonaktif tidak dapat masuk dan tidak diberi izin oleh Policy atau Gate.

| Aksi | Admin | Registrar | Nurse | Manager |
|---|---:|---:|---:|---:|
| Masuk, keluar, dan mengubah kata sandi sendiri | Ya | Ya | Ya | Ya |
| Mengelola poli, loket, dokter, jadwal, dan pengaturan | Ya | Tidak | Tidak | Tidak |
| Membuat, mengubah, mengubah peran, dan menonaktifkan akun pengguna | Ya | Tidak | Tidak | Tidak |
| Meninjau audit log | Ya | Tidak | Tidak | Tidak |
| Mencari, melihat, dan mengelola data pasien | Ya | Ya | Tidak | Tidak |
| Menghapus lunak data pasien | Ya | Tidak | Tidak | Tidak |
| Melihat data minimum pasien untuk pendaftaran kunjungan | Ya | Ya | Tidak | Tidak |
| Melihat data antrean minimum untuk pemanggilan | Ya | Ya | Ya | Tidak |
| Mendaftarkan kunjungan | Ya | Ya | Tidak | Tidak |
| Melihat antrean operasional | Ya | Ya | Ya | Tidak |
| Memanggil dan mengubah status antrean | Ya | Tidak | Ya | Tidak |
| Membatalkan antrean | Ya | Ya | Tidak | Tidak |
| Memulihkan tiket tidak hadir | Ya | Ya | Tidak | Tidak |
| Melihat laporan agregat | Ya | Tidak | Tidak | Ya |
| Mengekspor laporan agregat | Ya | Tidak | Tidak | Ya |
| Memverifikasi dan menggabungkan data pasien duplikat di loket | Ya | Ya | Tidak | Tidak |
| Melihat layar antrean publik dan tiket sendiri | Ya | Ya | Ya | Ya |

Daftar ini menjadi kebijakan awal berdasarkan aktor pada bagian 3. Hanya admin dan registrar dapat mencari, melihat detail, atau mengubah data pasien. Penghapusan lunak khusus admin. Nurse hanya menerima data antrean minimum saat fitur antrean dibangun dan tidak dapat membuka profil pasien. Manager tidak dapat mengakses data pasien individu. Seluruh akses data pasien dicatat dan layar publik tidak menampilkan identitas pasien.

## 7. Aturan bisnis

- BR-01: Nomor antrean unik per (poli, tanggal), berurutan mulai 1 setiap hari. Kode tampilan: kode poli + tiga digit, contoh `UMUM-012`.
- BR-02: Satu pasien tidak boleh memiliki dua antrean aktif pada poli dan tanggal yang sama. `active_key` kunjungan dikosongkan dalam transaksi yang sama saat tiket menjadi `done`, `cancelled`, atau `no_show`. Pemulihan `no_show` mengisi kembali kunci tersebut setelah mengunci pasien dan memastikan tidak ada kunjungan aktif lain untuk poli/tanggal yang sama; constraint unik tetap menjadi pengaman terakhir.
- BR-03: State machine status antrean:
  - `waiting` -> `called` -> `serving` -> `done`
  - `called` -> `waiting` (dipanggil ulang; maksimal 3 kali, lalu `no_show`)
  - `waiting` atau `called` -> `cancelled` (oleh registrar)
  - `no_show` -> `waiting` (pasien hadir kembali; oleh registrar; tercatat di audit)
  - Penutupan otomatis setelah hari layanan berakhir: tiket `waiting` yang belum pernah dipanggil menjadi `cancelled`; tiket `waiting` yang pernah dipanggil, `called`, atau `serving` menjadi `no_show`. Aksi ini dijalankan untuk hari layanan sebelumnya, mengosongkan `active_key`, dan dicatat sebagai `ticket.auto_closed`.
  Batas pengaturan `max_recall` dihitung dari jumlah panggilan berhasil (`call_count`): saat jumlah itu mencapai batas, tindakan panggil ulang mengubah status ke `no_show`. Dengan nilai contoh 3, tindakan panggil ulang ketiga menghasilkan `no_show`. Pemulihan mengatur `call_count` kembali ke 0 untuk siklus panggilan berikutnya; `called_at` tetap menyimpan waktu panggilan pertama.
- BR-04: Perubahan status mencatat waktu: `registered_at`, `called_at` (panggilan pertama), `served_at`, `finished_at`.
- BR-05: Waktu tunggu = `called_at` - `registered_at`. Rata-rata harian hanya mencakup tiket yang mencapai status `serving` atau `done`. `no_show` dan `cancelled` dilaporkan terpisah dan tidak masuk rata-rata. Tingkat tidak hadir = jumlah `no_show` dibagi jumlah tiket `done` + `no_show`; `cancelled`, `waiting`, `called`, dan `serving` tidak masuk pembilang maupun penyebut. Bila penyebut nol, tampilkan `Tidak tersedia`. Hari berjalan diberi label sementara karena status dan jumlah masih dapat berubah. Jumlah `cancelled` dan tiket belum selesai (`waiting`, `called`, `serving`) dilaporkan terpisah. Rentang laporan maksimal 92 hari. Median dan persentil 90 tidak dihitung karena fungsi persentil lintas MySQL/SQLite menambah kompleksitas query untuk manfaat yang belum terukur.
- BR-06: Layar antrean publik dan JSON hanya menampilkan kode antrean, nama poli, dan nama loket. Tiket publik berbasis token acak 40 karakter menampilkan kode antrean, nama poli, status, dan jumlah antrean di depan. Nama loket hanya ditampilkan saat status `called` atau `serving`. Tidak satu pun menampilkan nama pasien, tanggal lahir, NIK, atau telepon. Tiket tersedia hanya pada tanggal layanan dalam zona waktu Asia/Jakarta.
- BR-07: Pendaftaran online hanya untuk hari WIB yang sama, sebelum batas jam aktif di pengaturan, dan selama kuota poli belum terpenuhi. Pembatasan laju memakai alamat IP dan HMAC telepon; formulir memakai honeypot tanpa layanan pihak ketiga.
- BR-09: Pendaftaran online selalu membuat catatan pasien baru dengan `verified_at=null`. Sistem tidak menautkan pendaftaran ke pasien yang sudah ada dan tidak mengungkap kecocokan NIK atau telepon. Petugas registrar memeriksa identitas langsung di loket, menandai verifikasi, dan menggabungkan data duplikat secara manual memakai nomor pasien. Penggabungan memindahkan kunjungan, menolak benturan kunjungan aktif, dan dicatat di audit.
- BR-10: Kunci layar `/display` berupa nilai acak minimal 64 karakter yang dapat diputar admin. Kunci disertakan pada URL; `Referrer-Policy: no-referrer` mencegah pengirimannya sebagai referrer, tetapi riwayat browser dan log akses server tetap dapat menyimpannya.
- BR-08: Data pasien tidak dihapus permanen oleh pengguna biasa; gunakan soft delete. Kebijakan retensi ditetapkan bersama klinik.

## 8. Kriteria penerimaan utama

| Kebutuhan | Kriteria |
|---|---|
| FR-05 | Diberikan 20 permintaan pendaftaran serentak pada poli yang sama, seluruh nomor yang terbit unik dan berurutan tanpa celah |
| FR-06 | Transisi status yang tidak diizinkan oleh BR-03 ditolak dengan pesan jelas dan tidak mengubah data |
| FR-07 | Respons layar antrean tidak mengandung nama, NIK, atau nomor telepon |
| FR-07, FR-11 | JSON layar dan halaman tiket memakai allowlist bidang terpisah; loket tiket hanya tampil saat status dipanggil/dilayani; tidak memuat data pasien |
| FR-09 | Setiap pembukaan detail pasien menghasilkan satu entri audit berisi pengguna, aksi, waktu, dan ID objek |
| FR-08 | Rata-rata waktu tunggu pada data uji sesuai hitungan manual |
| FR-08 | Tingkat tidak hadir membagi `no_show` dengan `done` + `no_show`; cancelled dan status belum selesai dikecualikan; penyebut nol tampil sebagai `Tidak tersedia`; jumlah batal/belum selesai terpisah dan hari berjalan berlabel sementara |
| FR-06 | Perintah terjadwal menutup tiket hari sebelumnya sesuai riwayat panggilan, mengosongkan `active_key`, dan mencatat audit `ticket.auto_closed` |
| FR-08 | CSV tidak berisi data pasien dan sel yang dimulai `=`, `+`, `-`, atau `@` dinetralkan |
| FR-10 | NIK/telepon yang cocok tidak mengubah pesan atau menghubungkan pasien; pasien online berstatus belum diverifikasi |
| FR-11 | Token salah dan kedaluwarsa memberi respons sama; token kedaluwarsa tepat pada tengah malam WIB |
| NFR-01 | Pengguna tanpa izin menerima respons 403 pada seluruh endpoint sensitif |

## 9. Asumsi dan hal yang perlu divalidasi

- Jam layanan, jumlah poli, dokter, dan pengguna dikonfirmasi pada observasi awal.
- Baseline waktu tunggu diukur sebelum peluncuran.
- Acuan regulasi (UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi dan Permenkes No. 24 Tahun 2022 tentang Rekam Medis) perlu dikonfirmasi bersama klinik dan dosen sebelum klaim kepatuhan apa pun.

## 10. Catatan perubahan (Change Request)

| ID | Tanggal | Alasan | Cakupan | Dampak jadwal | Dampak biaya | Status |
|---|---|---|---|---|---|---|
| CR-01 | 2026-12-18 | Menyiapkan fondasi visual portofolio yang konsisten dan mudah dipakai sebelum restyle halaman operasional pada tahap UI-2. | Token tema, komponen Blade, layout responsif, portal publik minim data, dashboard agregat peran, ikon lokal, dan dokumentasi. Tidak mengubah aturan bisnis atau data pasien. Pengecualian akses tunggal: `/` menjadi portal publik berisi tautan daftar online, akses tiket dengan token yang sudah dimiliki pasien, masuk petugas, dan nama klinik bila tersedia; dashboard dipindahkan ke `/dashboard` dengan autentikasi dan Policy yang sama. | Menambah tahap UI-1 setelah Prompt 7a dan satu tahap UI-2 terpisah sebelum rilis; tanggal rilis akhir belum ditetapkan. Pengerjaan tidak dilakukan pada jam layanan. | Tidak ada biaya paket, layanan, atau aset pihak ketiga; hanya waktu pengembangan. | Disetujui pemilik produk melalui instruksi 2026-12-18 |
