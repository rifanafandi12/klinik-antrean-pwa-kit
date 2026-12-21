# Panduan desain UI

Dokumen ini mencatat keputusan visual dan interaksi pada tahap UI-1. Seluruh teks antarmuka memakai Bahasa Indonesia. Komponen memakai Blade anonim dan CSS lokal; tidak ada paket UI, ikon, font, atau CDN tambahan.

## Arah visual

Antarmuka memakai warna biru tenang, latar abu-biru yang lembut, permukaan putih, batas tipis, dan sudut membulat. Ringkasan memakai kartu metrik dan grafik batang SVG tujuh hari. Halaman operasional yang sudah ada tetap memakai alur dan kebijakan lama; token CSS membuat warna dasar dan permukaannya tetap terbaca pada tema gelap.

Palet dasar:

| Token | Terang | Gelap | Pemakaian |
|---|---|---|---|
| `background` | `#f4f7fc` | `#0b1220` | Latar halaman |
| `foreground` | `#142238` | `#eaf0fa` | Teks utama |
| `surface` | `#ffffff` | `#111c2e` | Kartu dan navigasi |
| `surface-raised` | `#f8faff` | `#16243a` | Permukaan bertingkat |
| `border` | `#d7e0ed` | `#2a3b55` | Garis pemisah |
| `muted-foreground` | `#46566f` | `#b2c2d9` | Teks sekunder |
| `primary` | `#345f9e` | `#91b5f4` | Aksi utama dan fokus |
| `destructive` | `#a8201a` | `#ff9389` | Kesalahan dan tindakan berisiko |

Tema awal mengikuti pengaturan perangkat. Pilihan terang, gelap, atau sistem disimpan pada `localStorage` dengan kunci `klinik-theme`; preferensi ciut menu disimpan terpisah. Jika penyimpanan browser tidak tersedia, halaman tetap berjalan dengan tema sistem dan menu terbuka.

## Layout dan navigasi

- `GET /` adalah portal publik minim data: tautan Daftar Online, Cek Tiket, Masuk Petugas, dan nama klinik dari pengaturan bila tersedia. Portal tidak memuat statistik, daftar, nilai pasien, audit, atau operasi.
- Pengguna yang sudah login dan membuka `/` diarahkan langsung ke `/dashboard`. Login berhasil juga diarahkan ke `/dashboard`; rute dashboard dan halaman operasional tetap memakai autentikasi aktif dan Gate/Policy yang sama.
- Desktop memakai menu samping yang dapat diciutkan, header dengan judul halaman dan nama petugas, menu akun berisi lencana peran, pemilih tema, dan pencarian menu `Ctrl+K`. Pencarian hanya mengarah ke halaman yang diizinkan; tidak menjalankan aksi.
- Navigasi bawah seluler: registrar Beranda, Pasien, Antrean, Menu; perawat Beranda, Antrean, Menu; manajer Beranda, Laporan, Menu; admin Beranda, Antrean, Pasien, Menu. Pilihan dibentuk dengan Gate/ability, sedangkan seluruh halaman tujuan tetap mengotorisasi permintaan.
- Dashboard menampilkan ubin akses cepat yang sama-sama dibatasi Gate: perawat hanya melihat antrean; registrar melihat pasien, pendaftaran kunjungan, dan antrean; manajer melihat laporan; admin melihat menu operasional dan administrasi.
- Tautan aktif pada navigasi samping dan navigasi bawah memakai `aria-current="page"` serta penanda warna dan latar.
- `start_url` manifest tetap `/`. Peramban petugas mengikuti pengalihan server ke `/dashboard`, tanpa halaman perantara.

## Komponen Blade lokal

Komponen anonim di `resources/views/components`:

- `x-icon`: SVG lokal dekoratif dengan pustaka nama ikon terbatas dan tanpa request jaringan.
- `x-ui.button`, `x-ui.card`, `x-ui.stat-card`, `x-ui.badge`, `x-ui.page-header`, `x-ui.empty-state`.
- `x-ui.input` dan `x-ui.select` menghubungkan label, kontrol, petunjuk, serta pesan validasi dengan ID yang stabil.
- `x-ui.dialog` memakai elemen HTML `<dialog>` untuk pengelolaan fokus bawaan peramban. Dialog reguler berada di tengah layar desktop; menu seluler tetap berupa panel dari bawah. `x-ui.dropdown` memakai `<details>`.

SVG ikon mengambil bentuk ikon Lucide dan disimpan lokal agar tidak ada dependensi runtime. Lisensi ISC dan pemberitahuan hak cipta disertakan pada [`licenses/LUCIDE-ISC.txt`](../licenses/LUCIDE-ISC.txt). [shadcn-admin](https://github.com/satnaing/shadcn-admin) menjadi referensi visual berlisensi MIT saja; kode dan asetnya tidak disalin.

Nama ikon yang didukung `x-icon`: `activity`, `alert`, `arrow-right`, `arrow-up-right`, `audit`, `building`, `calendar`, `chart`, `check`, `check-circle`, `clock`, `close`, `collapse`, `command`, `counters`, `dashboard`, `departments`, `doctors`, `expand`, `home`, `logout`, `menu`, `monitor`, `moon`, `password`, `patients`, `plus`, `queue`, `reports`, `schedules`, `search`, `settings`, `shield`, `sparkles`, `sun`, `ticket`, `users`, `visits`.

## Dashboard dan data

Dashboard menyajikan agregat tiket per hari dan per poli. Admin dan manajer mendapat rata-rata waktu tunggu, tingkat tidak hadir, jumlah dibatalkan, jumlah belum selesai, serta diagram tujuh hari. Registrar mendapat jumlah pendaftaran online yang belum diverifikasi. Perawat mendapat ringkasan jumlah antrean. Dashboard diperbarui setiap 30 detik.

Ringkasan audit untuk admin hanya membaca aksi dan waktu, tanpa nama pengguna, subjek, IP, metadata, atau nilai pasien. Komponen dashboard tidak membaca kolom pasien yang mengidentifikasi seseorang. Setiap angka berasal dari query agregat; nama poli adalah data master, bukan data pasien.

## Aksesibilitas dasar

- Setiap form memiliki label terhubung dan pesan kesalahan memakai `role="alert"`.
- Urutan DOM mengikuti alur baca dan tab. Tautan lewati ke konten menjadi fokus awal; input login tidak memakai `autofocus`.
- Kontrol sentuh utama memiliki tinggi minimum 44 piksel. Fokus keyboard terlihat dengan cincin tiga piksel. Dialog memakai tombol tutup berlabel dan dapat ditutup dengan Escape.
- Item menu aktif menandai lokasinya dengan `aria-current`; label yang disembunyikan saat menu samping diciutkan tetap tersedia bagi pembaca layar.
- Kontras token utama ditinjau dengan perhitungan warna. Status antrean menyertakan teks dan ikon selain warna.
- Animasi dan transisi dinonaktifkan oleh aturan `prefers-reduced-motion`.
- Ini tinjauan kode dan hasil Lighthouse, bukan klaim sertifikasi WCAG atau pengujian screen reader.

Kontras dihitung dari luminansi relatif warna CSS untuk teks normal (ambang AA 4,5:1). Semua pasangan yang ditinjau melampaui ambang tersebut.

| Tema | Teks utama/latar | Teks sekunder/latar | Teks/tombol utama | Ikon/permukaan tint | Status antrean terendah |
|---|---:|---:|---:|---:|---:|
| Terang | 14,86:1 | 6,93:1 | 6,41:1 | 5,40:1 | 7,11:1 |
| Gelap | 16,35:1 | 10,35:1 | 8,30:1 | 6,57:1 | 8,96:1 |

## CSP dan interaksi JavaScript

Interaksi antarmuka kecil memakai event listener pada `resources/js/app.js`; tidak ada atribut `onclick`, `onchange`, atau JavaScript inline buatan aplikasi. Dialog dan formulir token memakai atribut data biasa. Pencarian menu hanya menyaring tautan navigasi. Tidak ada kebutuhan `unsafe-eval`; build Livewire memakai mode CSP-safe yang sudah dikonfigurasi.

## Pemeriksaan visual

Gunakan Lighthouse pada portal, login, dan dashboard dengan viewport ponsel 375 px, tablet 768 px, dan desktop 1280 px. Periksa tema terang dan gelap, menu samping ciut, navigasi bawah, fokus keyboard, dialog tiket, grafik, keadaan kosong, dan konsol peramban. Angka pengukuran UI-1 dan batasan perangkat tercatat pada `docs/07-TESTING.md`.

Tangkapan layar portal dan dashboard UI-1 dibuat dengan Chromium pada viewport tepat 375, 768, dan 1280 piksel, untuk tema terang dan gelap. Data di tangkapan layar hanya data sintetis; tidak ada nilai pasien.

| Halaman | Viewport | Terang | Gelap |
|---|---|---|---|
| Portal | 375 × 900 | [Lihat](screenshots/ui-1/portal-375-light.png) | [Lihat](screenshots/ui-1/portal-375-dark.png) |
| Portal | 768 × 900 | [Lihat](screenshots/ui-1/portal-768-light.png) | [Lihat](screenshots/ui-1/portal-768-dark.png) |
| Portal | 1280 × 900 | [Lihat](screenshots/ui-1/portal-1280-light.png) | [Lihat](screenshots/ui-1/portal-1280-dark.png) |
| Dashboard | 375 × 900 | [Lihat](screenshots/ui-1/dashboard-375-light.png) | [Lihat](screenshots/ui-1/dashboard-375-dark.png) |
| Dashboard | 768 × 900 | [Lihat](screenshots/ui-1/dashboard-768-light.png) | [Lihat](screenshots/ui-1/dashboard-768-dark.png) |
| Dashboard | 1280 × 900 | [Lihat](screenshots/ui-1/dashboard-1280-light.png) | [Lihat](screenshots/ui-1/dashboard-1280-dark.png) |
