<?php
require_once __DIR__ . '/../../config/auth.php';
cekAkses('pengadaan');

require_once __DIR__ . '/../../config/database.php';

$pesan = $_SESSION['pesan'] ?? '';
unset($_SESSION['pesan']);

$sql = "SELECT p.idpengadaan, p.`timestamp` AS tanggal, p.STATUS AS status_pengadaan,
               p.total_nilai, v.nama_vendor, u.username
        FROM pengadaan p
        LEFT JOIN vendor v ON v.idvendor = p.vendor_idvendor
        LEFT JOIN `user` u ON u.iduser = p.user_iduser
        ORDER BY p.idpengadaan DESC";
$daftar = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

function labelStatus($s) {
    if ($s === 'P') return '<span class="badge proses">Diproses</span>';
    if ($s === 'S') return '<span class="badge aktif">Selesai</span>';
    return '<span class="badge nonaktif">' . htmlspecialchars((string) $s) . '</span>';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pengadaan Barang - Sistem Informasi</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/tema.css">
</head>
<body>

    <header class="atas">
        <span><a href="<?= BASE_URL ?>index.php">&larr; Dashboard</a></span>
        <span>
            <?= htmlspecialchars($_SESSION['username']) ?>
            (<?= htmlspecialchars($_SESSION['nama_role']) ?>)
            &nbsp;|&nbsp; <a href="<?= BASE_URL ?>logout.php">Keluar</a>
        </span>
    </header>

    <main>
        <div class="judul">
            <div>
                <h1>Pengadaan Barang</h1>
                <p>Daftar pemesanan barang ke vendor.</p>
            </div>
            <?php if (!baca_saja()): ?>
                <a href="tambah.php" class="btn btn-utama">+ Buat Pengadaan</a>
            <?php endif; ?>
        </div>

        <?php if ($pesan): ?>
            <div class="alert alert-sukses"><?= htmlspecialchars($pesan) ?></div>
        <?php endif; ?>

        <div class="kartu">
            <table>
                <thead>
                    <tr>
                        <th>No. Pengadaan</th>
                        <th>Tanggal</th>
                        <th>Vendor</th>
                        <th>Dibuat Oleh</th>
                        <th>Status</th>
                        <th class="angka">Total</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($daftar as $d): ?>
                    <tr>
                        <td>#<?= htmlspecialchars($d['idpengadaan']) ?></td>
                        <td><?= $d['tanggal'] ? date('d/m/Y H:i', strtotime($d['tanggal'])) : '-' ?></td>
                        <td><?= htmlspecialchars($d['nama_vendor'] ?? '-') ?></td>
                        <td><?= htmlspecialchars($d['username'] ?? '-') ?></td>
                        <td><?= labelStatus($d['status_pengadaan']) ?></td>
                        <td class="angka">Rp <?= number_format($d['total_nilai'], 0, ',', '.') ?></td>
                        <td><a href="detail.php?id=<?= (int) $d['idpengadaan'] ?>" class="btn btn-garis">Detail</a></td>
                    </tr>
                    <?php endforeach; ?>

                    <?php if (empty($daftar)): ?>
                    <tr><td colspan="7" class="kosong">Belum ada data pengadaan.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>

</body>
</html>