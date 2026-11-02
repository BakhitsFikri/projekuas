
<?php
require_once __DIR__ . '/../../config/database.php';

$id = $_GET['id'] ?? '';

if (!ctype_digit((string) $id)) {
    die('ID barang tidak valid.');
}

// Mengambil data barang berdasarkan ID
$stmt = $pdo->prepare(
    "SELECT * FROM barang WHERE idbarang = :id"
);
$stmt->execute([':id' => $id]);

$b = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$b) {
    die('Barang tidak ditemukan.');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $jenis = trim($_POST['jenis']);
    $nama = trim($_POST['nama']);
    $idsatuan = $_POST['idsatuan'] !== ''
        ? $_POST['idsatuan']
        : null;
    $status = $_POST['status'];
    $harga = $_POST['harga'];

    if ($jenis === '' || $nama === '' ||
        $status === '' || $harga === '') {

        $error = 'Data wajib diisi belum lengkap.';

    } elseif (!in_array($jenis, ['M', 'B', 'K'], true) ||
              !in_array($status, ['0', '1'], true) ||
              !ctype_digit($harga) ||
              ($idsatuan !== null && !ctype_digit($idsatuan))) {

        $error = 'Data yang dimasukkan tidak valid.';

    } else {
        try {
            $sql = "UPDATE barang SET
                    jenis = :jenis,
                    nama = :nama,
                    idsatuan = :idsatuan,
                    status = :status,
                    harga = :harga
                    WHERE idbarang = :id";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                ':jenis' => $jenis,
                ':nama' => $nama,
                ':idsatuan' => $idsatuan,
                ':status' => $status,
                ':harga' => $harga,
                ':id' => $id
            ]);

            header('Location: index.php');
            exit;

        } catch (PDOException $e) {
            $error = 'Gagal memperbarui data barang.';
        }
    }

    // Mempertahankan data yang dimasukkan jika validasi gagal
    $b['jenis'] = $jenis;
    $b['nama'] = $nama;
    $b['idsatuan'] = $idsatuan;
    $b['STATUS'] = $status;
    $b['harga'] = $harga;
}

$satuan = $pdo->query(
    "SELECT * FROM satuan ORDER BY idsatuan"
)->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Edit Barang</title>
</head>
<body>

    <h1>Edit Barang</h1>

    <?php if ($error): ?>
        <p style="color:red;">
            <?= htmlspecialchars($error) ?>
        </p>
    <?php endif; ?>

    <form method="POST">

        <label>ID Barang:</label><br>
        <input type="text"
               value="<?= htmlspecialchars($b['idbarang']) ?>"
               disabled>
        <br><br>

        <label>Jenis:</label><br>
        <select name="jenis" required>
            <?php foreach (['M', 'B', 'K'] as $jenis): ?>
                <option value="<?= $jenis ?>"
                    <?= $b['jenis'] === $jenis ? 'selected' : '' ?>>
                    <?= $jenis ?>
                </option>
            <?php endforeach; ?>
        </select>
        <br><br>

        <label>Nama Barang:</label><br>
        <input type="text" name="nama" maxlength="45"
               value="<?= htmlspecialchars($b['nama']) ?>"
               required>
        <br><br>

        <label>Satuan:</label><br>
        <select name="idsatuan">
            <option value="">-- Pilih Satuan --</option>

            <?php foreach ($satuan as $s): ?>
                <option value="<?= $s['idsatuan'] ?>"
                    <?= (string)$b['idsatuan'] ===
                        (string)$s['idsatuan'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($s['nama_satuan']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <br><br>

        <label>Status:</label><br>
        <select name="status" required>
            <option value="1"
                <?= $b['STATUS'] == 1 ? 'selected' : '' ?>>
                Aktif
            </option>
            <option value="0"
                <?= $b['STATUS'] == 0 ? 'selected' : '' ?>>
                Tidak Aktif
            </option>
        </select>
        <br><br>

        <label>Harga:</label><br>
        <input type="number" name="harga" min="0"
               value="<?= htmlspecialchars($b['harga']) ?>"
               required>
        <br><br>

        <button type="submit">Update Barang</button>
        <a href="index.php">Kembali</a>

    </form>

</body>
</html>
