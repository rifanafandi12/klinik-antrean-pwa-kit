# Skenario UAT Simulasi

## Tujuan dan batas sesi

Dokumen ini memandu uji penerimaan pengguna untuk Sistem Pendaftaran dan Antrean Pasien Klinik Pratama. Kasus K3 adalah kasus komposit untuk keperluan pembelajaran; tidak ada klinik nyata yang menjadi lokasi atau sumber data UAT. Gunakan hanya aplikasi lokal/staging terisolasi, akun demo, dan data fiktif yang jelas.

Jangan memasukkan nama, NIK, nomor telepon, tanggal lahir, foto, atau informasi lain milik orang sungguhan. Jangan menyalin cookie, token tiket, atau tautan pairing ke bukti temuan. Samarkan identitas akun demo pada tangkapan layar bila tidak diperlukan untuk memahami temuan.

## Persiapan

1. Fasilitator memastikan aplikasi berada di lingkungan UAT terisolasi dan data dapat diatur ulang tanpa menyentuh basis data klinik.
2. Siapkan akun demo untuk peran admin, registrar, nurse, dan manager. Kata sandi dibagikan secara langsung oleh fasilitator dan tidak dicatat pada dokumen ini.
3. Siapkan data `Pasien Contoh` dan `Pasien Tolok Ukur` dari seeder/perintah khusus local atau testing. Semua identitas harus jelas fiktif.
4. Siapkan satu tautan pendaftaran online dan tiket yang diterbitkan dari data fiktif, satu poli, loket, dan antrean.
5. Siapkan salinan cadangan basis data UAT khusus untuk TC09. Jangan memakai atau menghubungkan sesi ini ke sistem klinik.
6. Catat tanggal, versi commit, peramban, perangkat, dan nama/kode peserta pada lembar sesi terpisah tanpa data pasien.

## Skenario dan hasil

Isi kolom hasil setelah setiap skenario: `Lulus`, `Gagal`, atau `Tidak dijalankan`. Bila gagal, buat ID temuan dan isi formulir temuan di bawah.

| TC | Peran | Langkah uji | Hasil yang diharapkan | Hasil |
|---|---|---|---|---|
| TC01 | Registrar | 1. Buka halaman masuk. 2. Masuk dengan akun demo registrar. 3. Buka beranda dan navigasi antrean. | Masuk berhasil; halaman dan navigasi sesuai peran; tidak ada galat yang menghalangi tugas. | __________ |
| TC02 | Registrar | 1. Ketik alamat halaman administrasi pengguna pada bilah alamat. 2. Coba buka halaman pengaturan master data. | Sistem menolak akses dengan 403; isi administrasi tidak terlihat. | __________ |
| TC03 | Registrar | 1. Buka pendaftaran pasien baru. 2. Isi data `Pasien Contoh UAT` dengan tanggal lahir fiktif; isi telepon/NIK fiktif bila diminta. 3. Setujui pemberitahuan privasi dan simpan. | Pasien tersimpan; nomor pasien diterbitkan; data sensitif tidak tampil lengkap pada daftar hasil pencarian. | __________ |
| TC04 | Registrar dan fasilitator | 1. Fasilitator menjalankan simulasi 20 pendaftaran serentak pada poli yang sama di basis data UAT. 2. Registrar membuka papan antrean dan memeriksa kode yang terbit. | Seluruh nomor unik, berurutan, tanpa celah; setiap kunjungan mengacu pada data fiktif. | __________ |
| TC05 | Nurse | 1. Buka papan antrean untuk poli dan tanggal uji. 2. Panggil tiket fiktif yang menunggu. 3. Periksa layar `/display`. | Tiket berubah ke status dipanggil; layar hanya memuat kode antrean, nama poli, dan nama loket. Tidak ada identitas pasien. | __________ |
| TC06 | Registrar, lalu admin | 1. Registrar mencari `Pasien Contoh UAT` dan membuka detail. 2. Admin membuka Riwayat aktivitas. 3. Cari kejadian pembukaan detail berdasarkan waktu dan akun demo. | Detail hanya terlihat untuk peran berizin; satu kejadian akses tercatat tanpa nilai pribadi. | __________ |
| TC07 | Pasien online (disimulasikan peserta) | 1. Buka formulir pendaftaran online. 2. Daftar dengan identitas fiktif dan setujui pemberitahuan privasi. 3. Buka tiket dari tautan hasil pendaftaran. 4. Fasilitator uji tautan yang salah/kedaluwarsa. | Pendaftaran menghasilkan tiket sendiri; tiket tidak memuat nama/NIK/telepon; token salah dan kedaluwarsa menampilkan respons yang sama. | __________ |
| TC08 | Manager | 1. Masuk dengan akun demo manager. 2. Buka laporan untuk tanggal yang berisi data simulasi. 3. Bandingkan satu nilai agregat dengan hitungan fasilitator. | Manager dapat melihat laporan agregat; rata-rata dan tingkat tidak hadir sesuai aturan PRD; data individu tidak tampil. | __________ |
| TC09 | Admin dan fasilitator | 1. Fasilitator membuat cadangan basis data UAT. 2. Pulihkan cadangan ke basis data UAT terpisah. 3. Admin masuk dan memeriksa jumlah data fiktif serta fungsi dasar. | Data pulih konsisten dan aplikasi dapat digunakan pada basis data pemulihan; proses tidak menyentuh sistem lain. | __________ |
| TC10 | Semua peran | 1. Jalankan alur simulasi pendaftaran dan panggilan menggunakan formulir antrean kertas dan aplikasi secara paralel. 2. Ukur waktu dengan stopwatch. 3. Catat hambatan tanpa memakai jam layanan klinik nyata. | Alur simulasi tidak menambah waktu secara berarti dibanding catatan kertas; tidak ada dampak pada layanan klinik nyata. | __________ |
| TC11 | Nurse dan fasilitator | 1. Nurse coba melakukan tindakan yang tidak sah untuk status tiket saat ini melalui kontrol UI. 2. Fasilitator, pada lingkungan uji, coba transisi langsung yang tidak sah untuk memastikan pengamanan server. | Kontrol tidak sah tidak tersedia atau ditolak; status dan timestamp tiket tidak berubah. | __________ |
| TC12 | Semua peran | 1. Buka aplikasi dengan data fiktif. 2. Fasilitator memutus jaringan perangkat uji. 3. Buka navigasi baru ke aplikasi. 4. Ikuti prosedur manual yang ditampilkan. | Halaman offline berbahasa Indonesia tampil tanpa data pasien; prosedur cadangan dapat dipahami dan diikuti. | __________ |

## Panduan sesi 60 menit untuk 3–4 peserta

| Menit | Kegiatan | Peserta |
|---|---|---|
| 0–5 | Fasilitator menjelaskan tujuan, pembagian akun demo, larangan data nyata, dan cara melaporkan temuan. | Semua |
| 5–12 | Login, navigasi, serta uji batas akses halaman admin (TC01–TC02). | Registrar, nurse, manager; admin/fasilitator mengamati |
| 12–22 | Pencarian dan pendaftaran pasien fiktif, pembukaan detail, pemeriksaan audit (TC03 dan TC06). | Registrar dan admin |
| 22–35 | Simulasi pendaftaran serentak, papan antrean, panggilan, layar publik, dan transisi tidak sah (TC04, TC05, TC11). | Registrar, nurse, fasilitator |
| 35–43 | Pendaftaran online dan pemeriksaan tiket pasien (TC07). | Satu peserta berperan sebagai pasien online; fasilitator membantu tautan uji |
| 43–50 | Pemeriksaan laporan dan latihan perbandingan alur kertas/aplikasi (TC08 dan TC10). | Manager, registrar, nurse |
| 50–55 | Simulasi offline dan prosedur manual (TC12). | Semua |
| 55–60 | Tutup sesi, isi kolom hasil, triase temuan, dan catat keputusan tindak lanjut. TC09 dilakukan fasilitator di luar alur peserta bila waktu pemulihan melebihi sesi. | Semua |

Untuk tiga peserta, satu orang boleh menjalankan dua akun demo secara bergantian; jangan berbagi akun secara bersamaan. Admin/fasilitator dapat menjadi peserta keempat. TC04, TC09, dan langkah teknis TC11 dijalankan fasilitator pada basis data UAT terisolasi.

## Formulir temuan

Salin formulir berikut untuk setiap masalah. Bukti harus berupa tangkapan layar atau catatan yang sudah diperiksa dan bebas dari data pasien, kata sandi, cookie, token, serta URL rahasia.

| ID | Skenario/TC | Peran | Hasil aktual | Keparahan (kritis/penting/kosmetik) | Bukti yang aman |
|---|---|---|---|---|---|
| UAT-___ | TC___ | __________ | __________ | __________ | __________ |

**Panduan keparahan:**

- **Kritis:** kebocoran data, akses tanpa izin, nomor antrean ganda, atau alur inti tidak dapat digunakan.
- **Penting:** pekerjaan utama terhambat atau hasil bisnis keliru, tetapi tidak ada kebocoran kritis.
- **Kosmetik:** teks, tata letak, atau detail visual yang tidak menghalangi tugas inti.

## Catatan akhir sesi

| Tanggal dan waktu | Commit/versi | Peramban dan perangkat | Peserta/peran demo | Skenario lulus | Skenario gagal | ID temuan |
|---|---|---|---|---|---|---|
| __________ | __________ | __________ | __________ | __________ | __________ | __________ |

Hasil UAT adalah masukan untuk triase Prompt 7b. Jangan memperbaiki atau mengubah hasil yang dicatat selama sesi; simpan catatan fiktif dan aman untuk ditinjau pemilik proyek.
