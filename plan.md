# plan.md — Fitur Stok Minimum Produk

## Gambaran Umum

Menambahkan kolom `stok_minimum` pada tabel `produks` dan endpoint baru
`GET /api/produk/stok-rendah` yang mengembalikan produk dengan stok di bawah ambang batas.

---

## Langkah-Langkah

### Langkah 1 — Dokumen spesifikasi (PRD, ERD, OpenAPI)
**Selesai jika:** File `PRD.md`, `erd.md`, dan `openapi.yaml` ada di repo dan bisa dibaca tanpa
membuka kode implementasi apa pun.
**Gagal jika:** Salah satu file tidak ada, atau acceptance criteria tidak bisa diuji.
> Satu commit: `docs: add PRD, ERD, and OpenAPI spec for stok-minimum feature`

---

### Langkah 2 — Migrasi database
**Selesai jika:** File migrasi untuk kolom `stok_minimum` ada, constraint CHECK terdefinisi di
level DB, dan `php artisan migrate` jalan tanpa error.
**Gagal jika:** Migrasi error, atau constraint CHECK tidak ada di SQL mentah.
> Satu commit: `feat(db): add stok_minimum column with CHECK constraint to produks table`

---

### Langkah 3 — Tes acceptance criteria (MERAH dulu)
**Selesai jika:** File tes ada dan **gagal** saat dijalankan sebelum kode implementasi — dibuktikan
dengan output merah dari `php artisan test`.
**Gagal jika:** Tes langsung hijau sebelum ada implementasi (berarti tes tidak menguji apa pun).
> Satu commit: `test: add failing tests for stok-minimum validation and stok-rendah endpoint`

---

### Langkah 4 — Implementasi logika dan endpoint
**Selesai jika:** Semua tes dari Langkah 3 berwarna **hijau**, endpoint `/api/produk/stok-rendah`
merespons benar, dan validasi `stok_minimum >= 0` bekerja (422 untuk nilai negatif).
**Gagal jika:** Ada tes yang masih merah, atau tes diubah untuk meluluskan.
> Satu commit: `feat(produk): implement stok_minimum field and stok-rendah endpoint`

---

### Langkah 5 — Integrasi frontend
**Selesai jika:** Form tambah/edit produk memiliki field `Stok Minimum`, dan halaman produk
menampilkan indikator visual (badge merah/oranye) untuk produk dengan stok rendah.
**Gagal jika:** Perubahan backend tidak terlihat dari UI browser.
> Satu commit: `feat(frontend): show stok_minimum field and low-stock indicator`

---

## Catatan Urutan Commit

```
Langkah 1 → docs: add PRD, ERD, and OpenAPI spec for stok-minimum feature
Langkah 2 → feat(db): add stok_minimum column with CHECK constraint to produks table
Langkah 3 → test: add failing tests for stok-minimum validation and stok-rendah endpoint
Langkah 4 → feat(produk): implement stok_minimum field and stok-rendah endpoint
Langkah 5 → feat(frontend): show stok_minimum field and low-stock indicator
```

Urutan ini dapat diverifikasi dengan `git log --oneline`.
