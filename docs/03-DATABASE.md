# Skema Database (MySQL 8, utf8mb4)

Seluruh tabel memakai `id` bigint unsigned auto-increment dan `created_at`, `updated_at` kecuali disebut lain. Kunci asing memakai `restrictOnDelete` kecuali disebut lain.

## 1. ERD

```mermaid
erDiagram
  users ||--o{ audit_logs : "melakukan"
  polis ||--o{ doctor_schedules : "memiliki"
  doctors ||--o{ doctor_schedules : "bertugas"
  polis ||--o{ visits : "tujuan"
  patients ||--o{ visits : "memiliki"
  visits ||--|| queue_tickets : "menghasilkan"
  polis ||--o{ queue_tickets : "antrean"
  polis ||--o{ queue_counters : "penghitung"
  counters ||--o{ queue_tickets : "memanggil"
```

## 2. Tabel

### users
| Kolom | Tipe | Catatan |
|---|---|---|
| name | varchar(120) | |
| email | varchar(190) unique | |
| password | varchar(255) | hash bawaan Laravel |
| role | varchar(20) | enum: admin, registrar, nurse, manager; nilai model memakai PHP Enum `Role` |
| is_active | boolean default true | |
| last_login_at | timestamp null | |

### polis
| Kolom | Tipe | Catatan |
|---|---|---|
| code | varchar(10) unique | awalan kode antrean |
| name | varchar(100) | |
| is_active | boolean default true | |
| daily_quota | unsigned int null | batas pendaftaran online |

### counters (loket pemanggilan)
| Kolom | Tipe | Catatan |
|---|---|---|
| name | varchar(60) | contoh: Loket 1 |
| poli_id | fk null | |
| is_active | boolean default true | |

### doctors dan doctor_schedules
`doctors`: name, is_active. `doctor_schedules`: doctor_id, poli_id, day_of_week (0-6), start_time, end_time, is_active. Unik (doctor_id, poli_id, day_of_week, start_time).

### patients
| Kolom | Tipe | Catatan |
|---|---|---|
| patient_number | varchar(20) unique | dihasilkan sistem, contoh P-A1B2C3D4E5F6G7H8J9 |
| full_name | varchar(150) index | |
| birth_date | date | |
| sex | varchar(10) null | |
| phone | text null | terenkripsi (encrypted cast) |
| phone_hash | char(64) null index | HMAC untuk pencarian |
| nik | text null | terenkripsi |
| nik_hash | char(64) null unique | HMAC |
| consent_at | timestamp null | pencatatan pemberitahuan privasi |
| verified_at | timestamp null | verifikasi identitas di loket; null untuk pendaftaran online yang belum diperiksa |
| deleted_at | timestamp null | soft delete |

Tidak ada kolom alamat dan tidak ada data medis.

Indeks tambahan `patients_import_duplicate_index` pada `(full_name, birth_date)` mendukung pemeriksaan duplikat CSV tanpa memuat semua nama pasien ke memori. Deteksi nama membandingkan nama setelah trim dan penggabungan spasi dengan tanggal lahir; HMAC NIK menjadi kunci duplikat utama bila tersedia.

Perintah `patients:import-csv` menerima CSV UTF-8 dengan header dan urutan tepat `full_name,birth_date,sex,phone,nik`. `full_name` wajib (maksimal 150 karakter); `birth_date` wajib dengan format `YYYY-MM-DD`, tanggal nyata, dan tidak boleh di masa depan; `sex` opsional (`female` atau `male`); `phone` opsional dan dinormalisasi; `nik` opsional, tetapi bila diisi harus 16 digit. Impor tidak menetapkan `consent_at` atau `verified_at`; keduanya tetap null sampai ada pencatatan yang benar. Gunakan `--dry-run` sebelum impor, verifikasi jumlah hasil, lalu hapus berkas CSV asli dari perangkat dan penyimpanan sementara. Contoh berkas fiktif ada di `tests/fixtures/patients-import-sample.csv`.

Nomor pasien menggunakan awalan `P-` dan 18 karakter acak dari generator kriptografis Laravel, dengan batasan unik dan percobaan ulang terbatas bila bertabrakan. Nilai tersebut tidak diturunkan dari ID atau jumlah rekaman sehingga tidak mengungkap urutan pendaftaran.

### visits
| Kolom | Tipe | Catatan |
|---|---|---|
| patient_id | fk | |
| poli_id | fk | |
| doctor_id | fk null | |
| visit_date | date | |
| source | varchar(10) | counter atau online |
| created_by | fk users null | null untuk online |

Indeks: (visit_date, poli_id). Untuk mempertahankan batasan satu kunjungan aktif yang sama di MySQL dan SQLite, `active_key` berisi HMAC dengan konteks `active-visit:v1` dari ID pasien, poli, dan tanggal untuk kunjungan aktif dan dijaga unik. Kunci memakai `PATIENT_HASH_KEY` agar rotasi `APP_KEY` tidak melemahkan batasan; prosedur rotasi `PATIENT_HASH_KEY` harus menghitung ulang hash pasien dan `active_key` dalam pemeliharaan terkontrol. `cancelled_at` nullable hanya menandai pembatalan; saat tiket menjadi `done`, `cancelled`, atau `no_show`, `active_key` diatur null dalam transaksi yang sama. Pemulihan `no_show` mengisi ulang kunci setelah pemeriksaan kunjungan aktif lain. Aksi tetap memeriksa BR-02 dalam transaksi dan indeks unik menjadi pengaman untuk permintaan bersamaan. `source` memakai enum PHP `VisitSource` dengan nilai `counter` atau `online`.

### queue_tickets
| Kolom | Tipe | Catatan |
|---|---|---|
| visit_id | fk unique | |
| poli_id | fk | |
| queue_date | date | |
| number | unsigned int | |
| code | varchar(20) | contoh UMUM-012 |
| status | varchar(15) | waiting, called, serving, done, no_show, cancelled |
| priority | tinyint default 0 | |
| public_token | char(40) unique | tautan tiket pasien |
| call_count | tinyint default 0 | |
| counter_id | fk null | |
| registered_at, called_at, served_at, finished_at | timestamp null | |

Batasan unik: (poli_id, queue_date, number). Indeks: (queue_date, poli_id, status).

### queue_counters
| Kolom | Tipe | Catatan |
|---|---|---|
| poli_id | fk | |
| queue_date | date | |
| last_number | unsigned int default 0 | |

Kunci primer gabungan (poli_id, queue_date). Tanpa `id`.

Kedua tabel memiliki `created_at` dan `updated_at` sesuai aturan umum. `call_count` menghitung pemanggilan berhasil. Nilai pengaturan `max_recall` berupa integer 1 sampai 255. Pada nilai contoh `max_recall=3`, dua tindakan panggil ulang pertama mengembalikan tiket ke `waiting`; tindakan panggil ulang ketiga menjadikannya `no_show`. Pemulihan mengatur penghitung ke nol untuk siklus berikutnya, sementara `called_at` tetap menyimpan waktu panggilan pertama. `public_token` tidak ditampilkan pada papan antrean internal.

### audit_logs (append-only)
| Kolom | Tipe | Catatan |
|---|---|---|
| user_id | fk null | |
| action | varchar(50) | contoh patient.viewed, ticket.called |
| auditable_type, auditable_id | varchar, bigint | |
| ip_address | varchar(45) | |
| user_agent | varchar(255) null | |
| metadata | json null | tanpa data pribadi |
| created_at | timestamp | tanpa updated_at |

`user_id` nullable untuk event tanpa pengguna, seperti login gagal, dan memakai `restrictOnDelete` agar akun tidak mengubah atau menghapus catatan audit. Indeks tersedia untuk aksi/waktu, pengguna/waktu, dan objek audit. Aplikasi tidak menyediakan operasi ubah atau hapus pada tabel ini; model menolak update/delete. Batasi izin pengguna database bila memungkinkan.

### settings
`key` (varchar(100), unik), `value` (text), `is_active` (boolean default true). Contoh: jam layanan, batas panggil ulang, batas jam pendaftaran online, kunci tampilan layar.

## 3. Pengalokasi nomor antrean (pseudokode)

```text
DB::transaction(attempts: 3):
  counter = QueueCounter(poli, date).lockForUpdate().firstOrCreate(last_number = 0)
  counter.last_number += 1
  counter.save()
  ticket = QueueTicket.create(number = counter.last_number, code = poli.code + "-" + pad3(number), ...)
```

## 4. Seeder

Data fiktif yang jelas (nama seperti "Pasien Contoh 01"), satu akun per peran dengan kata sandi acak yang dicetak satu kali ketika akun contoh baru dibuat dari konsol lokal interaktif, dan poli/loket/dokter/jadwal contoh. Kata sandi tidak dicetak di CI. Nilai pengaturan jam layanan adalah nilai contoh, bukan jadwal resmi klinik. Jangan menyalin data pasien nyata. Seeder tidak membuat data atau akun contoh di produksi; admin pertama dibuat melalui perintah Artisan interaktif.
