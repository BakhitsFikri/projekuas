
<?php
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/database.php';

cekAkses('view');

// Mengambil data dari MySQL VIEW
$stmt = $pdo->query("SELECT * FROM view_barang");
$dataBarang = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>View Data Barang</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>

    <h2>Data Barang (MySQL View)</h2>

    <p>
        <a href="<?= BASE_URL ?>index.php">Kembali ke Dashboard</a>
    </p>

    <table border="1" cellpadding="10" cellspacing="0">
        <thead>
            <tr>
                <th>ID Barang</th>
                <th>Nama Barang</th>
                <th>Jenis</th>
                <th>Satuan</th>
                <th>Harga</th>
                <th>Status</th>
            </tr>
        </thead>

        <tbody>
            <?php if (count($dataBarang) > 0): ?>
                <?php foreach ($dataBarang as $barang): ?>
                    <tr>
                        <td><?= htmlspecialchars($barang['idbarang']) ?></td>
                        <td><?= htmlspecialchars($barang['nama']) ?></td>
                        <td><?= htmlspecialchars($barang['jenis']) ?></td>
                        <td><?= htmlspecialchars($barang['nama_satuan']) ?></td>
                        <td>Rp <?= number_format($barang['harga'], 0, ',', '.') ?></td>
                        <td><?= htmlspecialchars($barang['status']) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="6">Belum ada data barang.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

</body>
</html>
