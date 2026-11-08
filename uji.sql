USE uts_pbd;

-- ===================================================================
-- PENGUJIAN
-- ===================================================================

-- a. Stok awal barang 1 (jalankan hanya jika kartu_stok masih kosong)
INSERT INTO kartu_stok (idkartu_stok, jenis_transaksi, masuk, keluar, stok, created_at, idtransaksi, idbarang)
SELECT COALESCE(MAX(idkartu_stok), 0) + 1, 'P', 50, 0, 50, NOW(), 0, 1 FROM kartu_stok;

-- b. Cek stok sebelum penjualan
SELECT fn_stok_barang(1) AS stok_sebelum;

-- c. Kasir (iduser 3) membeli 2 Kopi Bubuk (idbarang 1)
CALL sp_tambah_penjualan(NULL, 3, 1, 2);

-- d. Bukti trigger berjalan: stok berkurang 2 dan tercatat di kartu_stok
SELECT fn_stok_barang(1) AS stok_sesudah;
SELECT * FROM kartu_stok WHERE idbarang = 1;
SELECT * FROM penjualan;
SELECT * FROM detail_penjualan;

-- e. Uji validasi: stok tidak cukup
CALL sp_tambah_penjualan(NULL, 3, 1, 1000);