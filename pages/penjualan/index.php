
<?php
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/database.php';

wajibLogin();
cekAkses('penjualan');

// Ambil data penjualan
$stmt = $pdo->query("
    SELECT
        p.idpenjualan,
        p.created_at,
        p.subtotal_nilai,
        p.ppn,
        p.total_nilai,
        u.username
    FROM penjualan p
    LEFT JOIN user u ON p.iduser = u.iduser
    ORDER BY p.created_at DESC, p.idpenjualan DESC
");

$data = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Data Penjualan</title>
    <style>
        
/* ===== TEMA HIJAU PENJUALAN ===== */

body {
    margin: 0;
    padding: 35px;
    background: #edf3f0 !important;
    font-family: Arial, Helvetica, sans-serif;
    color: #263548;
}

/* Judul */
h1, h2, h3 {
    color: #1d604d;
}

/* Tombol Tambah Penjualan */
a[href*="tambah"] {
    display: inline-block;
    background: #1d604d;
    color: white !important;
    padding: 12px 20px;
    border-radius: 8px;
    text-decoration: none !important;
    margin: 12px 0 20px;
}

a[href*="tambah"]:hover {
    background: #174d3e;
}

/* Tabel */
table {
    width: 100% !important;
    border-collapse: collapse;
    background: white;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 5px 20px rgba(31, 65, 52, 0.06);
}

/* Header tabel */
table thead th {
    background: #1d604d !important;
    color: white !important;
    padding: 16px;
    text-align: left;
    border: 1px solid #1d604d !important;
}

/* Isi tabel */
table tbody td {
    padding: 16px;
    border: 1px solid #e1e9e5 !important;
    color: #263548;
}

/* Warna baris selang-seling */
table tbody tr:nth-child(even) {
    background: #f5f9f7;
}

table tbody tr:hover {
    background: #e8f2ed;
}

/* Link lain */
a {
    color: #1d604d;
}

/* Tombol kembali */
a[href*="index.php"] {
    text-decoration: none;
}

/* Responsive */
@media (max-width: 768px) {
    body {
        padding: 15px;
    }

    table {
        min-width: 750px;
    }
}
    </style>
</head>
<body>

<div class="container">
    <h2>Data Penjualan</h2>
    <p>Halaman Kasir</p>

    <?php if (!baca_saja()): ?>
        <a href="tambah.php" class="tambah">+ Tambah Penjualan</a>
    <?php endif; ?>

    <table>
        <thead>
            <tr>
                <th>No.</th>
                <th>ID Penjualan</th>
                <th>Tanggal</th>
                <th>Kasir</th>
                <th>Subtotal</th>
                <th>PPN</th>
                <th>Total</th>
            </tr>
        </thead>

        <tbody>
            <?php if (count($data) > 0): ?>
                <?php $no = 1; ?>
                <?php foreach ($data as $row): ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td><?= htmlspecialchars($row['idpenjualan']) ?></td>
                        <td><?= htmlspecialchars($row['created_at']) ?></td>
                        <td><?= htmlspecialchars($row['username'] ?? '-') ?></td>
                        <td>Rp<?= number_format($row['subtotal_nilai'], 0, ',', '.') ?></td>
                        <td>Rp<?= number_format($row['ppn'], 0, ',', '.') ?></td>
                        <td>Rp<?= number_format($row['total_nilai'], 0, ',', '.') ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="7" class="kosong">
                        Belum ada data penjualan.
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

    <a href="<?= BASE_URL ?>index.php" class="kembali">
        ← Kembali ke Dashboard
    </a>
</div>

</body>
</html>
