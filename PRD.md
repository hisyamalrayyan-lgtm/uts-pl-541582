# PRD — Fitur Pembatasan Stok Minimum Produk

## Masalah

Pengelola toko tidak dapat mengetahui kapan stok produk mendekati habis. Saat ini sistem hanya
menyimpan jumlah stok tanpa batas peringatan, sehingga produk bisa habis sebelum sempat dipesan
ulang. Dibutuhkan mekanisme yang memberi tahu pengelola saat stok suatu produk jatuh di bawah
ambang batas minimum yang telah ditetapkan.

## Penggunanya Siapa

Pengelola toko (admin) yang menginput dan memantau stok produk melalui aplikasi web.

## Out of Scope

- Notifikasi otomatis via email/SMS/push notification
- Pemesanan ulang stok secara otomatis ke supplier
- Penetapan stok minimum per lokasi/gudang
- Riwayat perubahan stok minimum

## Acceptance Criteria

1. **[AC-1]** Pengelola dapat menetapkan `stok_minimum` (integer ≥ 0) saat membuat atau memperbarui
   produk; jika tidak disertakan, nilainya default ke `0`.

2. **[AC-2]** Endpoint `GET /api/produk/stok-rendah` mengembalikan daftar produk yang stoknya
   **sama dengan atau di bawah** `stok_minimum`-nya, **bukan sekadar di bawah nol**. Produk dengan
   `stok_minimum = 0` dan `stok = 0` **ikut muncul** dalam daftar ini.

3. **[AC-3]** Jika `stok_minimum` diisi dengan nilai negatif (mis. `-1`), API menolak permintaan
   dengan status **422 Unprocessable Entity** dan pesan validasi yang jelas — bukan 500 atau 200.

4. **[AC-4]** Jika sebuah produk memiliki `stok = 5` dan `stok_minimum = 10`, produk tersebut
   **wajib muncul** dalam respons `GET /api/produk/stok-rendah`. Jika kemudian stoknya diperbarui
   menjadi `stok = 15`, produk tersebut **harus hilang** dari daftar tersebut.

5. **[AC-5]** Kolom `stok_minimum` pada tabel `produks` memiliki constraint `CHECK (stok_minimum >= 0)`
   di level basis data — bukan hanya validasi aplikasi. Mencoba menyisipkan nilai negatif langsung
   lewat SQL mentah menghasilkan error database, bukan sukses diam-diam.
