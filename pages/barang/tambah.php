
<?php
require_once __DIR__ . '/../../config/database.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $idbarang = trim($_POST['idbarang']);
    $jenis    = trim($_POST['jenis']);
    $nama     = trim($_POST['nama']);
    $idsatuan = $_POST['idsatuan'] !== ''
        ? $_POST['idsatuan']
        : null;
    $status   = $_POST['status'];
    $harga    = $_POST['harga'];

    if ($idbarang === '' || $jenis === '' || $nama === '' ||
        $status === '' || $harga === '') {

        $error = 'Semua data wajib diisi kecuali satuan.';

    } elseif (!ctype_digit($idbarang) ||
              !ctype_digit($harga) ||
              ($idsatuan !== null && !ctype_digit($idsatuan))) {

        $error = 'ID, harga, dan satuan harus berupa angka.';

    } elseif (!in_array($jenis, ['M', 'B', 'K'], true) ||
              !in_array($status, ['0', '1'], true)) {

        $error = 'Jenis atau status tidak valid.';

    } else {
        try {
            $sql = "INSERT INTO barang
                    (idbarang, jenis, nama, idsatuan, status, harga)
                    VALUES
                    (:idbarang, :jenis, :nama, :idsatuan, :status, :harga)";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                ':idbarang' => $idbarang,
                ':jenis'    => $jenis,
                ':nama'     => $nama,
                ':idsatuan' => $idsatuan,
                ':status'   => $status,
                ':harga'    => $harga
            ]);

            header('Location: index.php');
            exit;

        } catch (PDOException $e) {
            $error = 'Gagal menyimpan data. Pastikan ID barang belum digunakan dan satuan tersedia.';
        }
    }
}

// Mengambil daftar satuan
$satuan = $pdo->query(
    "SELECT * FROM satuan ORDER BY idsatuan"
)->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Tambah Barang</title>
</head>
<body>

    <h1>Tambah Barang</h1>

    <?php if ($error): ?>
        <p style="color:red;">
            <?= htmlspecialchars($error) ?>
        </p>
    <?php endif; ?>

    <form method="POST">

        <label>ID Barang:</label><br>
        <input type="number" name="idbarang" required>
        <br><br>

        <label>Jenis:</label><br>
        <select name="jenis" required>
            <option value="">-- Pilih Jenis --</option>
            <option value="M">M</option>
            <option value="B">B</option>
            <option value="K">K</option>
        </select>
        <br><br>

        <label>Nama Barang:</label><br>
        <input type="text" name="nama" maxlength="45" required>
        <br><br>

        <label>Satuan:</label><br>
        <select name="idsatuan">
            <option value="">-- Pilih Satuan --</option>
            <?php foreach ($satuan as $s): ?>
                <option value="<?= $s['idsatuan'] ?>">
                    <?= htmlspecialchars($s['nama_satuan']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <br><br>

        <label>Status:</label><br>
        <select name="status" required>
            <option value="1">Aktif</option>
            <option value="0">Tidak Aktif</option>
        </select>
        <br><br>

        <label>Harga:</label><br>
        <input type="number" name="harga" min="0" required>
        <br><br>

        <button type="submit">Simpan Barang</button>
        <a href="index.php">Kembali</a>

    </form>

</body>
</html>
