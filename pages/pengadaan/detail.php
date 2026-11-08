<?php
require_once __DIR__ . '/../../config/auth.php';
cekAkses('pengadaan');

require_once __DIR__ . '/../../config/database.php';

$id = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare(
    "SELECT p.idpengadaan, p.`timestamp` AS tanggal, p.STATUS AS status_pengadaan,
            p.subtotal_nilai, p.ppn, p.total_nilai, v.nama_vendor, u.username
     FROM pengadaan p
     LEFT JOIN vendor v ON v.idvendor = p.vendor_idvendor
     LEFT JOIN `user` u ON u.iduser = p.user_iduser
     WHERE p.idpengadaan = ?"
);
$stmt->execute([$id]);
$p = $stmt->fetch(PDO::FETCH_ASSOC);

$items = [];
if ($p) {
    $stmtItem = $pdo->prepare(
        "SELECT b.nama, d.jumlah, d.harga_satuan, d.subtotal
         FROM detail_pengadaan d
         LEFT JOIN barang b ON b.idbarang = d.idbarang
         WHERE d.idpengadaan = ?
         ORDER BY d.iddetail_pengadaan"
    );
    $stmtItem->execute([$id]);
    $items = $stmtItem->fetchAll(PDO::FETCH_ASSOC);
}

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
    <title>Detail Pengadaan - Sistem Informasi</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/tema.css">
</head>
<body>

    <header class="atas">
        <span><a href="index.php">&larr; Daftar Pengadaan</a></span>
        <span>
            <?= htmlspecialchars($_SESSION['username']) ?>
            (<?= htmlspecialchars($_SESSION['nama_role']) ?>)
            &nbsp;|&nbsp; <a href="<?= BASE_URL ?>logout.php">Keluar</a>
        </span>
    </header>

    <main>
        <?php if (!$p): ?>
            <div class="alert alert-error">Data pengadaan tidak ditemukan.</div>
            <a href="index.php" class="btn btn-batal">Kembali</a>
        <?php else: ?>
            <div class="judul">
                <div>
                    <h1>Pengadaan #<?= (int) $p['idpengadaan'] ?></h1>
                    <p>Rincian barang yang dipesan.</p>
                </div>
            </div>

            <div class="kartu isi">
                <div class="info">
                    <div><small>Tanggal</small><?= $p['tanggal'] ? date('d/m/Y H:i', strtotime($p['tanggal'])) : '-' ?></div>
                    <div><small>Vendor</small><?= htmlspecialchars($p['nama_vendor'] ?? '-') ?></div>
                    <div><small>Dibuat oleh</small><?= htmlspecialchars($p['username'] ?? '-') ?></div>
                    <div><small>Status</small><?= labelStatus($p['status_pengadaan']) ?></div>
                </div>
            </div>

            <div class="kartu">
                <table>
                    <thead>
                        <tr>
                            <th>Barang</th>
                            <th class="angka">Jumlah</th>
                            <th class="angka">Harga Satuan</th>
                            <th class="angka">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $it): ?>
                        <tr>
                            <td><?= htmlspecialchars($it['nama'] ?? '-') ?></td>
                            <td class="angka"><?= (int) $it['jumlah'] ?></td>
                            <td class="angka">Rp <?= number_format($it['harga_satuan'], 0, ',', '.') ?></td>
                            <td class="angka">Rp <?= number_format($it['subtotal'], 0, ',', '.') ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($items)): ?>
                        <tr><td colspan="4" class="kosong">Belum ada rincian barang.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="ringkasan">
                <div><span>Subtotal</span><span>Rp <?= number_format($p['subtotal_nilai'], 0, ',', '.') ?></span></div>
                <div><span>PPN</span><span>Rp <?= number_format($p['ppn'], 0, ',', '.') ?></span></div>
                <div class="total"><span>Total</span><span>Rp <?= number_format($p['total_nilai'], 0, ',', '.') ?></span></div>
            </div>
        <?php endif; ?>
    </main>

</body>
</html>