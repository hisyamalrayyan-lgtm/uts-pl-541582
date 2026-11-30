# ERD — Fitur Stok Minimum Produk

## Tabel

### `produks` (dimodifikasi)

| Kolom          | Tipe             | Constraint                        | Keterangan                             |
|----------------|------------------|-----------------------------------|----------------------------------------|
| `id`           | BIGINT UNSIGNED  | PRIMARY KEY, AUTO INCREMENT       | Identitas unik produk                  |
| `nama`         | VARCHAR(255)     | NOT NULL                          | Nama produk                            |
| `deskripsi`    | TEXT             | NULLABLE                          | Deskripsi opsional                     |
| `harga`        | DECIMAL(15,2)    | NOT NULL, CHECK (harga >= 0)      | Harga jual produk                      |
| `stok`         | INT              | NOT NULL, DEFAULT 0               | Jumlah stok saat ini                   |
| `stok_minimum` | INT              | NOT NULL, DEFAULT 0, CHECK (stok\_minimum >= 0) | Ambang batas stok minimum |
| `created_at`   | TIMESTAMP        | NULLABLE                          | Waktu dibuat (Laravel default)         |
| `updated_at`   | TIMESTAMP        | NULLABLE                          | Waktu diperbarui (Laravel default)     |

## Relasi

Tabel `produks` adalah tabel tunggal tanpa relasi baru pada fitur ini. Kolom `stok_minimum`
ditambahkan langsung ke tabel yang sudah ada.

## Migrasi

File: `database/migrations/xxxx_xx_xx_add_stok_minimum_to_produks_table.php`

```php
Schema::table('produks', function (Blueprint $table) {
    $table->integer('stok_minimum')->default(0)->after('stok');
});

// Constraint CHECK di level database
DB::statement('ALTER TABLE produks ADD CONSTRAINT chk_stok_minimum_non_negative CHECK (stok_minimum >= 0)');
```

## Aturan Bisnis yang Ditegakkan di Database

- `stok_minimum >= 0` — constraint CHECK di level MySQL/MariaDB, bukan hanya validasi Laravel.
  Mencoba INSERT atau UPDATE dengan nilai negatif langsung via SQL akan gagal dengan error database.
