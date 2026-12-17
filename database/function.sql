USE uts_pbd;
DELIMITER $$

DROP FUNCTION IF EXISTS fn_stok_barang$$
CREATE FUNCTION fn_stok_barang (p_idbarang INT)
RETURNS INT
READS SQL DATA
BEGIN
DECLARE v_stok INT;

SELECT stok INTO v_stok
FROM kartu_stok
WHERE idbarang = p_idbarang
ORDER BY created_at DESC, idkartu_stok DESC
LIMIT 1;

IF v_stok IS NULL THEN
RETURN 0;
END IF;

RETURN v_stok;
END$$

DELIMITER ;