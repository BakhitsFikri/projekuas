USE uts_pbd;

-- ===================================================================
-- 1. FUNCTION fn_stok_barang
--    Menghitung stok terakhir sebuah barang dari tabel kartu_stok
-- ===================================================================
DELIMITER $$
DROP FUNCTION IF EXISTS fn_stok_barang$$
CREATE FUNCTION fn_stok_barang (p_idbarang INT)
RETURNS INT
READS SQL DATA
BEGIN
DECLARE v_stok INT;
SELECT stok INTO v_stok FROM kartu_stok
WHERE idbarang = p_idbarang
ORDER BY created_at DESC, idkartu_stok DESC
LIMIT 1;
IF v_stok IS NULL THEN
RETURN 0;
END IF;
RETURN v_stok;
END$$
DELIMITER ;

-- Cara memanggil:
SELECT fn_stok_barang(1) AS stok;


-- ===================================================================
-- 2. TRIGGER trg_penjualan_stok
--    Setiap ada data baru di detail_penjualan, otomatis dicatat
--    barang keluar di kartu_stok dan stok barang berkurang
-- ===================================================================
DELIMITER //
DROP TRIGGER IF EXISTS trg_penjualan_stok //
CREATE TRIGGER trg_penjualan_stok
AFTER INSERT ON detail_penjualan
FOR EACH ROW
BEGIN
DECLARE v_stok INT;
DECLARE v_idkartu BIGINT;
SET v_stok = fn_stok_barang(new.idbarang);
SELECT COALESCE(MAX(idkartu_stok), 0) + 1 INTO v_idkartu FROM kartu_stok;
INSERT INTO kartu_stok (idkartu_stok, jenis_transaksi, masuk, keluar, stok, created_at, idtransaksi, idbarang)
VALUES (v_idkartu, 'J', 0, new.jumlah, v_stok - new.jumlah, NOW(), new.penjualan_idpenjualan, new.idbarang);
END //
DELIMITER ;


-- ===================================================================
-- 3. STORED PROCEDURE sp_tambah_penjualan
--    p_idpenjualan = NULL  -> membuat nota penjualan baru
--    p_idpenjualan = angka -> menambah barang ke nota yang sudah ada
--    Harga jual = harga barang + margin aktif, PPN 11%
-- ===================================================================

DELIMITER $$
DROP PROCEDURE IF EXISTS sp_tambah_penjualan$$
CREATE PROCEDURE sp_tambah_penjualan(p_idpenjualan INT, p_iduser INT, p_idbarang INT, p_jumlah INT)
BEGIN
DECLARE v_harga INT;
DECLARE v_idmargin INT;
DECLARE v_margin DOUBLE;
DECLARE v_harga_jual INT;
DECLARE v_idpenj INT;
DECLARE v_iddetail INT;
DECLARE v_subtotal INT;
DECLARE v_ppn INT;

SELECT harga INTO v_harga FROM barang
WHERE idbarang = p_idbarang AND STATUS = 1;

SELECT idmaargin_penjualan, person INTO v_idmargin, v_margin
FROM margin_penjualan
WHERE STATUS = 1
ORDER BY created_at DESC, idmaargin_penjualan DESC
LIMIT 1;

IF v_harga IS NULL THEN
SELECT 'Barang tidak ditemukan atau tidak aktif' AS pesan;
ELSEIF p_jumlah IS NULL OR p_jumlah <= 0 THEN
SELECT 'Jumlah harus lebih dari 0' AS pesan;
ELSEIF fn_stok_barang(p_idbarang) < p_jumlah THEN
SELECT 'Stok tidak cukup' AS pesan;
ELSEIF v_idmargin IS NULL THEN
SELECT 'Tidak ada margin penjualan yang aktif' AS pesan;
ELSEIF p_idpenjualan IS NOT NULL AND (SELECT COUNT(*) FROM penjualan WHERE idpenjualan = p_idpenjualan) = 0 THEN
SELECT 'Nota penjualan tidak ditemukan' AS pesan;
ELSE
SET v_harga_jual = ROUND(v_harga * (1 + v_margin / 100));

IF p_idpenjualan IS NULL THEN
SELECT COALESCE(MAX(idpenjualan), 0) + 1 INTO v_idpenj FROM penjualan;
INSERT INTO penjualan (idpenjualan, created_at, subtotal_nilai, ppn, total_nilai, iduser, idmaargin_penjualan)
VALUES (v_idpenj, NOW(), 0, 0, 0, p_iduser, v_idmargin);
ELSE
SET v_idpenj = p_idpenjualan;
END IF;

SELECT COALESCE(MAX(iddetail_penjualan), 0) + 1 INTO v_iddetail FROM detail_penjualan;
INSERT INTO detail_penjualan (iddetail_penjualan, harga_satuan, jumlah, subtotal, penjualan_idpenjualan, idbarang)
VALUES (v_iddetail, v_harga_jual, p_jumlah, v_harga_jual * p_jumlah, v_idpenj, p_idbarang);

SELECT SUM(subtotal) INTO v_subtotal FROM detail_penjualan
WHERE penjualan_idpenjualan = v_idpenj;
SET v_ppn = ROUND(v_subtotal * 0.11);

UPDATE penjualan
SET subtotal_nilai = v_subtotal, ppn = v_ppn, total_nilai = v_subtotal + v_ppn
WHERE idpenjualan = v_idpenj;

SELECT v_idpenj AS idpenjualan, v_subtotal AS subtotal_nilai, v_ppn AS ppn, v_subtotal + v_ppn AS total_nilai;
END IF;
END$$
DELIMITER ;