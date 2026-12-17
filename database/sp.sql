USE uts_pbd;

DELIMITER $$

DROP PROCEDURE IF EXISTS sp_tambah_penjualan$$

CREATE PROCEDURE sp_tambah_penjualan(
    p_idpenjualan INT,
    p_iduser INT,
    p_idbarang INT,
    p_jumlah INT
)
BEGIN
    DECLARE v_harga INT;
    DECLARE v_idmargin INT;
    DECLARE v_margin DOUBLE;
    DECLARE v_harga_jual INT;
    DECLARE v_idpenj INT;
    DECLARE v_subtotal INT;
    DECLARE v_ppn INT;

    -- Mengambil harga barang yang aktif
    SELECT harga INTO v_harga
    FROM barang
    WHERE idbarang = p_idbarang
    AND STATUS = 1;

    -- Mengambil margin penjualan yang aktif
    SELECT idmaargin_penjualan, person
    INTO v_idmargin, v_margin
    FROM margin_penjualan
    WHERE STATUS = 1
    ORDER BY created_at DESC, idmaargin_penjualan DESC
    LIMIT 1;

    -- Validasi transaksi
    IF v_harga IS NULL THEN
        SELECT 'Barang tidak ditemukan atau tidak aktif' AS pesan;

    ELSEIF p_jumlah IS NULL OR p_jumlah <= 0 THEN
        SELECT 'Jumlah harus lebih dari 0' AS pesan;

    ELSEIF fn_stok_barang(p_idbarang) < p_jumlah THEN
        SELECT 'Stok tidak cukup' AS pesan;

    ELSEIF v_idmargin IS NULL THEN
        SELECT 'Tidak ada margin penjualan yang aktif' AS pesan;

    ELSEIF p_idpenjualan IS NOT NULL
    AND (SELECT COUNT(*) FROM penjualan
         WHERE idpenjualan = p_idpenjualan) = 0 THEN
        SELECT 'Nota penjualan tidak ditemukan' AS pesan;

    ELSE
        -- Menghitung harga jual berdasarkan margin
        SET v_harga_jual =
        ROUND(v_harga * (1 + v_margin / 100));

        -- Membuat nota baru jika ID penjualan NULL
        IF p_idpenjualan IS NULL THEN

            INSERT INTO penjualan (
                created_at,
                subtotal_nilai,
                ppn,
                total_nilai,
                iduser,
                idmaargin_penjualan
            )
            VALUES (
                NOW(),
                0,
                0,
                0,
                p_iduser,
                v_idmargin
            );

            -- Mengambil ID penjualan yang baru dibuat
            SET v_idpenj = LAST_INSERT_ID();

        ELSE
            SET v_idpenj = p_idpenjualan;
        END IF;

        -- Memasukkan detail barang yang dijual
        INSERT INTO detail_penjualan (
            harga_satuan,
            jumlah,
            subtotal,
            penjualan_idpenjualan,
            idbarang
        )
        VALUES (
            v_harga_jual,
            p_jumlah,
            v_harga_jual * p_jumlah,
            v_idpenj,
            p_idbarang
        );

        -- Menghitung subtotal seluruh barang dalam nota
        SELECT SUM(subtotal)
        INTO v_subtotal
        FROM detail_penjualan
        WHERE penjualan_idpenjualan = v_idpenj;

        -- Menghitung PPN 11%
        SET v_ppn = ROUND(v_subtotal * 0.11);

        -- Memperbarui total nota penjualan
        UPDATE penjualan
        SET subtotal_nilai = v_subtotal,
            ppn = v_ppn,
            total_nilai = v_subtotal + v_ppn
        WHERE idpenjualan = v_idpenj;

        -- Menampilkan hasil transaksi
        SELECT
            v_idpenj AS idpenjualan,
            v_subtotal AS subtotal_nilai,
            v_ppn AS ppn,
            v_subtotal + v_ppn AS total_nilai;

    END IF;
END$$

DELIMITER ;
