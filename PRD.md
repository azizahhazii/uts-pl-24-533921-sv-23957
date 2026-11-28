# PRD: Pencatatan Penyesuaian Stok (Stock Adjustment)

## 1. Masalah
Pada aplikasi inventaris saat ini, perubahan jumlah stok hanya bisa dilakukan dengan mengedit angka stok secara langsung pada data barang tanpa jejak riwayat maupun alasan perubahan. Akibatnya, admin gudang tidak dapat melacak penyebab selisih stok (barang rusak, hilang, atau koreksi stok opname) dan sering terjadi kesalahan input yang membuat stok menjadi negatif.

## 2. Penggunanya Siapa
- **Admin Gudang / Staf Inventaris**: Mencatat penambahan (`in`) atau pengurangan (`out`) stok barang beserta nomor referensi dan keterangan alasan penyesuaian melalui antarmuka web.

## 3. Out of Scope
- Persetujuan berjenjang (*multi-level approval*) oleh manajer sebelum stok berubah.
- Pembatalan (*void/rollback*) transaksi penyesuaian stok yang sudah tersimpan.
- Ekspor laporan mutasi stok ke format PDF/Excel atau pemindaian barcode.

## 4. Acceptance Criteria
1. **Validasi Stok Tidak Boleh Negatif**: Permintaan penyesuaian keluar (`type: "out"`) dengan `quantity` lebih besar dari `stock` item saat ini wajib ditolak dengan status HTTP `422` dan stok item tidak berubah.
2. **Aturan Bisnis Keterangan Wajib untuk Kehilangan/Kerusakan Besar**: Apabila `type` bernilai `"out"`, `quantity >= 10`, dan `reason` mengandung kata `"rusak"` atau `"hilang"` (tidak peka huruf besar/kecil), maka field `notes` wajib diisi minimal 15 karakter; jika tidak terpenuhi, permintaan wajib ditolak dengan status HTTP `422`.
3. **Keunikan Kode Referensi & Pembaruan Stok Atomik**: Permintaan valid (`type: "in"` atau `"out"`) dengan `reference_code` unik mengembalikan status HTTP `201`, menyimpan riwayat ke tabel `stock_adjustments`, dan memperbarui kolom `stock` pada tabel `items` secara akurat. Jika `reference_code` sudah pernah digunakan, sistem menolak dengan status HTTP `422`.