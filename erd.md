# ERD & Skema Basis Data: Fitur Stock Adjustment

## Relasi Entitas
- `items` (1) ——— (N) `stock_adjustments`
  Satu barang (`items`) dapat memiliki banyak catatan penyesuaian stok (`stock_adjustments`). Penghapusan barang dibatasi (`ON DELETE RESTRICT`) agar riwayat audit stok tidak hilang.

## Struktur Tabel `stock_adjustments`

| Kolom | Tipe Data | Constraint / Aturan Database | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | `PRIMARY KEY`, `AUTO_INCREMENT` | ID unik catatan penyesuaian |
| `item_id` | `BIGINT UNSIGNED` | `NOT NULL`, `FOREIGN KEY` -> `items(id)` `ON DELETE RESTRICT` | Relasi ke barang yang disesuaikan |
| `reference_code` | `VARCHAR(50)` | `NOT NULL`, `UNIQUE` | Kode bukti penyesuaian (mis. `ADJ-2026-001`) |
| `type` | `ENUM('in','out')` | `NOT NULL` | Arah penyesuaian: `in` (tambah) atau `out` (kurang) |
| `quantity` | `INT UNSIGNED` | `NOT NULL` | Jumlah unit yang disesuaikan (minimal 1) |
| `reason` | `VARCHAR(100)` | `NOT NULL` | Kategori alasan (mis. `Stok Opname`, `Barang Rusak`) |
| `notes` | `TEXT` | `NULLABLE` | Catatan detail (wajib >= 15 karakter pada aturan bisnis rusak/hilang >= 10 unit) |
| `created_at` | `TIMESTAMP` | `NULLABLE` | Waktu pencatatan dibuat |
| `updated_at` | `TIMESTAMP` | `NULLABLE` | Waktu pencatatan diperbarui |

## Penegakan Integritas di Level Database
1. **Foreign Key (`item_id`)**: Menjamin penyesuaian hanya bisa dibuat untuk barang yang benar-benar terdaftar di tabel `items`.
2. **Unique Index (`reference_code`)**: Mencegah pencatatan ganda (*double submit*) dengan nomor dokumen referensi yang sama langsung di level MySQL.
3. **Not Null & Unsigned (`quantity`, `type`, `reason`)**: Menolak nilai kosong atau jumlah negatif pada kolom kuantitas di tingkat skema database.