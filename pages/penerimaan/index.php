<?php
require_once __DIR__ . '/../../config/auth.php';
cekAkses('penerimaan');

require_once __DIR__ . '/../../config/database.php';

$pesan = $_SESSION['pesan'] ?? '';
unset($_SESSION['pesan']);

// Pengadaan yang belum diterima (status P)
$menunggu = $pdo->query(
    "SELECT p.idpengadaan, p.`timestamp` AS tanggal, p.total_nilai, v.nama_vendor, u.username
     FROM pengadaan p
     LEFT JOIN vendor v ON v.idvendor = p.vendor_idvendor
     LEFT JOIN `user` u ON u.iduser = p.user_iduser
     WHERE p.STATUS = 'P'
     ORDER BY p.idpengadaan ASC"
)->fetchAll(PDO::FETCH_ASSOC);

// Riwayat penerimaan
$riwayat = $pdo->query(
    "SELECT n.idpenerimaan, n.created_at, n.idpengadaan, v.nama_vendor, u.username,
            (SELECT COALESCE(SUM(jumlah_terima), 0)
             FROM detail_penerimaan WHERE idpenerimaan = n.idpenerimaan) AS total_qty
     FROM penerimaan n
     LEFT JOIN pengadaan p ON p.idpengadaan = n.idpengadaan
     LEFT JOIN vendor v ON v.idvendor = p.vendor_idvendor
     LEFT JOIN `user` u ON u.iduser = n.iduser
     ORDER BY n.idpenerimaan DESC"
)->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Penerimaan Barang - Sistem Informasi</title>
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
                <h1>Penerimaan Barang</h1>
                <p>Terima barang dari pengadaan yang sudah dipesan ke vendor.</p>
            </div>
        </div>

        <?php if ($pesan): ?>
            <div class="alert alert-sukses"><?= htmlspecialchars($pesan) ?></div>
        <?php endif; ?>

        <h3 style="color:#1f5f4a;">Menunggu Diterima</h3>
        <div class="kartu">
            <table>
                <thead>
                    <tr>
                        <th>No. Pengadaan</th>
                        <th>Tanggal</th>
                        <th>Vendor</th>
                        <th>Dipesan Oleh</th>
                        <th class="angka">Total</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($menunggu as $m): ?>
                    <tr>
                        <td>#<?= (int) $m['idpengadaan'] ?></td>
                        <td><?= $m['tanggal'] ? date('d/m/Y H:i', strtotime($m['tanggal'])) : '-' ?></td>
                        <td><?= htmlspecialchars($m['nama_vendor'] ?? '-') ?></td>
                        <td><?= htmlspecialchars($m['username'] ?? '-') ?></td>
                        <td class="angka">Rp <?= number_format($m['total_nilai'], 0, ',', '.') ?></td>
                        <td>
                            <?php if (!baca_saja()): ?>
                                <a href="terima.php?id=<?= (int) $m['idpengadaan'] ?>" class="btn btn-utama">Terima</a>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($menunggu)): ?>
                    <tr><td colspan="6" class="kosong">Tidak ada pengadaan yang menunggu diterima.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <h3 style="color:#1f5f4a;">Riwayat Penerimaan</h3>
        <div class="kartu">
            <table>
                <thead>
                    <tr>
                        <th>No. Penerimaan</th>
                        <th>Tanggal</th>
                        <th>Dari Pengadaan</th>
                        <th>Vendor</th>
                        <th>Diterima Oleh</th>
                        <th class="angka">Total Barang</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($riwayat as $r): ?>
                    <tr>
                        <td>#<?= (int) $r['idpenerimaan'] ?></td>
                        <td><?= $r['created_at'] ? date('d/m/Y H:i', strtotime($r['created_at'])) : '-' ?></td>
                        <td>#<?= (int) $r['idpengadaan'] ?></td>
                        <td><?= htmlspecialchars($r['nama_vendor'] ?? '-') ?></td>
                        <td><?= htmlspecialchars($r['username'] ?? '-') ?></td>
                        <td class="angka"><?= (int) $r['total_qty'] ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($riwayat)): ?>
                    <tr><td colspan="6" class="kosong">Belum ada penerimaan.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>

</body>
</html>