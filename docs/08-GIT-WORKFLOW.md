# Alur Git dan CI

## 1. Cabang

- `main`: selalu dapat dirilis. Dilindungi: merge hanya lewat pull request dengan CI hijau.
- Cabang kerja: `feat/<ringkas>`, `fix/<ringkas>`, `docs/<ringkas>`, `chore/<ringkas>`, `test/<ringkas>`.
- Satu tugas satu cabang. Hapus cabang setelah merge.

## 2. Commit (Conventional Commits)

Format: `<tipe>(<ruang>): <ringkasan imperatif, huruf kecil, tanpa titik>`

Tipe: `feat`, `fix`, `docs`, `test`, `refactor`, `chore`, `ci`, `perf`, `build`.

Contoh:

```text
feat(queue): add atomic ticket number allocator
fix(display): remove patient name from public payload
test(queue): add concurrency test for number allocation
docs(prd): clarify no-show restore rule
```

Aturan: commit kecil dan bermakna, tanpa emoji, tanpa rahasia, tanpa file build atau `.env`.

## 3. Pull request

Gunakan templat berikut pada `.github/pull_request_template.md`:

```markdown
## Ringkasan
Apa yang berubah dan mengapa.

## Kebutuhan terkait
FR-xx / NFR-xx / BR-xx

## Pengujian
- [ ] php artisan test
- [ ] ./vendor/bin/pint --test
- [ ] ./vendor/bin/phpstan analyse

## Privasi dan keamanan
- [ ] Tidak ada data pribadi pada log, layar publik, URL, atau cache service worker
- [ ] Otorisasi dan test 403 ditinjau

## Dokumentasi
- [ ] Dokumen dan CHANGELOG diperbarui
- [ ] Catatan AI diperbarui bila relevan
```

## 4. CI (GitHub Actions)

Workflow aktif ada di `.github/workflows/ci.yml` dan berjalan pada pull request serta push ke `main`. Workflow menyiapkan PHP 8.4, Node.js 22, dan MySQL 8; memasang dependensi Composer dan npm; menjalankan migrasi, rollback, lalu migrasi ulang; membangun aset; lalu memeriksa Pint, Larastan, Pest melalui profil `phpunit.mysql.xml`, serta audit dependensi.

Aksi GitHub dipatok ke commit SHA dan diberi komentar versi rilisnya. Perbarui SHA setelah meninjau rilis upstream, bukan hanya mengganti tag versi. Pipeline baru dapat berjalan setelah repositori diunggah ke GitHub dan workflow diaktifkan.

## 5. Rilis

Penomoran semantik: `v0.x` selama pengembangan, `v1.0.0` pada peluncuran. Setiap rilis: perbarui `CHANGELOG.md` (format Keep a Changelog), buat tag, dan catatan rilis GitHub.

## 6. Kebersihan repositori

- `.gitignore` mencakup `.env`, `vendor/`, `node_modules/`, `storage/*.key`, berkas build, dan cadangan database.
- Jangan pernah meng-commit dump database atau data pasien, termasuk untuk pengujian.
- Bila rahasia terlanjur ter-commit: putar rahasia tersebut, lalu bersihkan riwayat.

## 7. Presentasi portofolio

README jelas, tangkapan layar tanpa data pribadi (gunakan data fiktif), diagram ERD, tautan dokumen, dan lencana status CI.
