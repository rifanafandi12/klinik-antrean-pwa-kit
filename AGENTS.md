# AGENTS.md

Instruksi tetap untuk agen pengkodean (Codex) pada repositori ini. Baca seluruh file ini sebelum mengerjakan tugas apa pun.

## 1. Konteks proyek

- Nama: Sistem Pendaftaran dan Antrean Pasien Klinik Pratama (PWA).
- Latar: proyek mata kuliah IF517 Manajemen Proyek Teknologi Informasi, kasus K3 (Klinik Pratama, Medan). Dikerjakan secara individu oleh pemilik repositori.
- Masalah: pendaftaran dan antrean pasien manual sehingga waktu tunggu tidak terkendali.
- Batasan utama: privasi data pasien wajib dijaga, dan jam layanan klinik tidak boleh terganggu.
- Sumber kebenaran fungsional: `docs/01-PRD.md`. Jika ada konflik antara permintaan di chat dan PRD, hentikan dan tanyakan.

## 2. Stack (wajib, jangan diganti tanpa persetujuan)

- Laravel 13 (PHP 8.3 atau lebih baru; target PHP 8.4), MySQL 8.x.
- Antarmuka: Blade + Livewire + Tailwind CSS, dibangun dengan Vite.
- PWA: web app manifest + service worker (lihat `docs/05-PWA-SPEC.md`).
- Pengujian: Pest. Gaya kode: Laravel Pint. Analisis statis: Larastan.
- Sebelum memakai API framework atau paket, periksa dokumentasi resmi Laravel 13 yang berlaku. Jangan mengandalkan ingatan untuk sintaks versi lama.
- Pilih starter kit resmi Laravel yang tersedia untuk Laravel 13 bila diperlukan, dan catat alasannya di `docs/02-ARCHITECTURE.md`.

## 3. Perintah standar

```bash
composer install
cp .env.example .env && php artisan key:generate
php artisan migrate --seed
npm install && npm run dev
php artisan test            # Pest
./vendor/bin/pint           # format kode
./vendor/bin/phpstan analyse
composer audit && npm audit
```

Seluruh perintah di atas harus lulus sebelum tugas dinyatakan selesai.

## 4. Struktur dan konvensi kode

- `declare(strict_types=1);` pada file PHP baru.
- Controller dan komponen Livewire tipis. Logika bisnis ada di `app/Actions` (satu aksi satu tanggung jawab) atau `app/Services`.
- Validasi lewat Form Request atau aturan validasi Livewire. Otorisasi lewat Policy dan Gate, bukan pengecekan peran manual di view.
- Status, peran, dan sumber pendaftaran memakai PHP Enum (`app/Enums`).
- Akses data memakai Eloquent dan query builder berparameter. Hindari raw query kecuali ada alasan tertulis. Cegah N+1 dengan eager loading.
- Penamaan: kode, tabel, kolom, dan commit memakai bahasa Inggris; teks antarmuka dan dokumen memakai bahasa Indonesia.
- Perubahan skema selalu lewat migrasi baru. Jangan mengubah migrasi yang sudah di-commit ke `main`.
- Setiap fitur baru wajib disertai test (feature test untuk alur, unit test untuk aturan bisnis).

## 5. Aturan privasi dan keamanan (tidak boleh dilanggar)

1. Jangan menyimpan data medis klinis (diagnosis, resep, hasil pemeriksaan). Di luar lingkup.
2. Data pasien minimum: nama, tanggal lahir, jenis kelamin (opsional), nomor telepon, NIK (opsional). Tidak ada kolom alamat.
3. Nomor telepon dan NIK disimpan terenkripsi (encrypted cast) dengan kolom hash (HMAC) untuk pencarian.
4. Layar antrean publik hanya menampilkan kode antrean, nama poli, dan nama loket. Halaman tiket pasien berbasis token acak menampilkan kode antrean, nama poli, status, jumlah antrean di depan, dan nama loket hanya saat status dipanggil atau dilayani. Tanpa nama pasien.
5. Setiap pembacaan, perubahan, dan ekspor data pasien tercatat di audit log (tanpa menyimpan nilai data pribadi di log).
6. Jangan menulis data pribadi ke log aplikasi, pesan error, atau URL.
7. Service worker tidak boleh men-cache halaman atau respons yang memuat data pasien.
8. Tidak ada rahasia di repositori. Semua konfigurasi sensitif lewat `.env`. `.env` tidak pernah di-commit.
9. Rincian lengkap ada di `docs/04-SECURITY-PRIVACY.md`.

## 6. Alur kerja agen

1. Baca `docs/01-PRD.md`, dokumen terkait tugas, dan file kode yang akan disentuh.
2. Untuk tugas besar, sajikan rencana singkat (file yang dibuat atau diubah, asumsi, risiko) lalu lanjutkan bila tidak ada keberatan.
3. Kerjakan dalam langkah kecil yang dapat dikembalikan. Satu tugas satu branch (lihat `docs/08-GIT-WORKFLOW.md`).
4. Tulis test, jalankan Pint, Larastan, dan test suite.
5. Perbarui dokumen yang terdampak dan `CHANGELOG.md`.
6. Tambahkan catatan pada `docs/09-AI-USAGE-LOG.md` untuk sesi yang menghasilkan kode bermakna.
7. Laporkan hasil dengan format pada bagian 8.

## 7. Larangan

- Tidak memakai emoji atau emotikon di kode, antarmuka, komentar, commit, dan dokumen.
- Tidak menjalankan perintah destruktif (`migrate:fresh` pada data nyata, hapus tabel, `git push --force`, `git reset --hard`) tanpa konfirmasi eksplisit.
- Tidak menambah dependensi tanpa alasan. Setiap paket baru dicatat di `docs/02-ARCHITECTURE.md` beserta alasannya.
- Tidak membuat data pasien palsu yang menyerupai data nyata. Seeder memakai data fiktif yang jelas.
- Tidak mengklaim "sesuai regulasi" atau "aman penuh". Tulis apa yang diterapkan dan apa yang belum diverifikasi.

## 8. Format laporan setelah tugas selesai

1. Ringkasan perubahan (maksimal sepuluh baris).
2. Daftar file yang dibuat dan diubah.
3. Perintah verifikasi yang dijalankan beserta hasilnya (test, Pint, Larastan).
4. Asumsi yang diambil dan hal yang perlu diputuskan pemilik proyek.
5. Risiko atau utang teknis yang tersisa.

## 9. Definition of Done

- Kriteria penerimaan pada PRD terpenuhi.
- Test baru lulus, seluruh test lama lulus, Pint dan Larastan bersih.
- Tidak ada pelanggaran aturan pada bagian 5.
- Dokumentasi dan CHANGELOG diperbarui.
- Commit mengikuti Conventional Commits.
