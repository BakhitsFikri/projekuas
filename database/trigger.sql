USE uts_pbd;
DELIMITER //

DROP TRIGGER IF EXISTS trg_penjualan_stok //

CREATE TRIGGER trg_penjualan_stok
AFTER INSERT ON detail_penjualan
FOR EACH ROW
BEGIN
    DECLARE v_stok INT;

    -- Mengambil stok terakhir barang
    SET v_stok = fn_stok_barang(NEW.idbarang);

    -- Mencatat barang keluar ke kartu stok
    INSERT INTO kartu_stok (
        jenis_transaksi,
        masuk,
        keluar,
        stok,
        created_at,
        idtransaksi,
        idbarang
    )
    VALUES (
        'J',
        0,
        NEW.jumlah,
        v_stok - NEW.jumlah,
        NOW(),
        NEW.penjualan_idpenjualan,
        NEW.idbarang
    );
END //

DELIMITER ;
