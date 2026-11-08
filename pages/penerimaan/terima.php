<?php
require_once __DIR__ . '/../../config/auth.php';
cekAkses('penerimaan');

// Role yang hanya boleh melihat (Supervisor) tidak boleh menerima barang
if (baca_saja()) {
    http_response_code(403);
    die('Akses ditolak: role Anda hanya dapat melihat data.');
}

require_once __DIR__ . '/../../config/database.php';

$id = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare(
    "SELECT p.idpengadaan, p.STATUS AS status_pengadaan, p.`timestamp` AS tanggal, v.nama_vendor
     FROM pengadaan p
     LEFT JOIN vendor v ON v.idvendor = p.vendor_idvendor
     WHERE p.idpengadaan = ?"
);
$stmt->execute([$id]);
$p = $stmt->fetch(PDO::FETCH_ASSOC);

$items = [];
if ($p) {
    $stmtItem = $pdo->prepare(
        "SELECT d.iddetail_pengadaan, d.idbarang, b.nama, d.jumlah, d.harga_satuan
         FROM detail_pengadaan d
         LEFT JOIN barang b ON b.idbarang = d.idbarang
         WHERE d.idpengadaan = ?
         ORDER BY d.iddetail_pengadaan"
    );
    $stmtItem->execute([$id]);
    $items = $stmtItem->fetchAll(PDO::FETCH_ASSOC);
}

$sudahDiterima = $p && $p['status_pengadaan'] !== 'P';
$error = '';

if ($p && !$sudahDiterima && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $terima = $_POST['terima'] ?? [];
    $rows = [];

    foreach ($items as $it) {
        $jml = (int) ($terima[$it['iddetail_pengadaan']] ?? 0);
        if ($jml < 0 || $jml > (int) $it['jumlah']) {
            $error = 'Jumlah diterima untuk "' . $it['nama'] . '" tidak boleh melebihi jumlah pesanan.';
            break;
        }
        if ($jml > 0) {
            $rows[] = ['idbarang' => (int) $it['idbarang'], 'jumlah' => $jml, 'harga' => (int) $it['harga_satuan']];
        }
    }
    if ($error === '' && count($rows) === 0) {
        $error = 'Isi minimal satu barang yang diterima.';
    }

    if ($error === '') {
        try {
            $pdo->beginTransaction();

            // Cegah penerimaan ganda untuk pengadaan yang sama
            $cek = $pdo->prepare("SELECT STATUS FROM pengadaan WHERE idpengadaan = ? FOR UPDATE");
            $cek->execute([$id]);
            if ($cek->fetchColumn() !== 'P') {
                throw new Exception('Pengadaan ini sudah diterima.');
            }

            $idpenerimaan = (int) $pdo->query("SELECT COALESCE(MAX(idpenerimaan), 0) + 1 FROM penerimaan")->fetchColumn();
            $iddetail     = (int) $pdo->query("SELECT COALESCE(MAX(iddetail_penerimaan), 0) FROM detail_penerimaan")->fetchColumn();
            $idkartu      = (int) $pdo->query("SELECT COALESCE(MAX(idkartu_stok), 0) FROM kartu_stok")->fetchColumn();

            // STATUS 'S' = selesai diterima
            $pdo->prepare(
                "INSERT INTO penerimaan (idpenerimaan, created_at, STATUS, idpengadaan, iduser)
                 VALUES (?, NOW(), 'S', ?, ?)"
            )->execute([$idpenerimaan, $id, $_SESSION['iduser']]);

            $stmtDetail = $pdo->prepare(
                "INSERT INTO detail_penerimaan
                    (iddetail_penerimaan, idpenerimaan, barang_idbarang, jumlah_terima, harga_satuan_terima, sub_total_terima)
                 VALUES (?, ?, ?, ?, ?, ?)"
            );
            $stmtStok = $pdo->prepare(
                "SELECT stok FROM kartu_stok WHERE idbarang = ?
                 ORDER BY created_at DESC, idkartu_stok DESC LIMIT 1"
            );
            $stmtKartu = $pdo->prepare(
                "INSERT INTO kartu_stok
                    (idkartu_stok, jenis_transaksi, masuk, keluar, stok, created_at, idtransaksi, idbarang)
                 VALUES (?, 'P', ?, 0, ?, NOW(), ?, ?)"
            );

            foreach ($rows as $r) {
                $iddetail++;
                $stmtDetail->execute([
                    $iddetail, $idpenerimaan, $r['idbarang'], $r['jumlah'],
                    $r['harga'], $r['harga'] * $r['jumlah']
                ]);

                // Tambah stok di kartu stok
                $stmtStok->execute([$r['idbarang']]);
                $stokAwal = (int) ($stmtStok->fetchColumn() ?: 0);

                $idkartu++;
                $stmtKartu->execute([$idkartu, $r['jumlah'], $stokAwal + $r['jumlah'], $idpenerimaan, $r['idbarang']]);
            }

            // Pengadaan ditandai selesai
            $pdo->prepare("UPDATE pengadaan SET STATUS = 'S' WHERE idpengadaan = ?")->execute([$id]);

            $pdo->commit();
            $_SESSION['pesan'] = 'Penerimaan #' . $idpenerimaan . ' berhasil disimpan. Stok barang sudah bertambah.';
            header('Location: index.php');
            exit;
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = 'Gagal menyimpan penerimaan: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Terima Barang - Sistem Informasi</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/tema.css">
</head>
<body>

    <header class="atas">
        <span><a href="index.php">&larr; Penerimaan Barang</a></span>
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

        <?php elseif ($sudahDiterima): ?>
            <div class="alert alert-error">Pengadaan #<?= (int) $p['idpengadaan'] ?> sudah diterima sebelumnya.</div>
            <a href="index.php" class="btn btn-batal">Kembali</a>

        <?php else: ?>
            <div class="judul">
                <div>
                    <h1>Terima Barang dari Pengadaan #<?= (int) $p['idpengadaan'] ?></h1>
                    <p>Vendor: <?= htmlspecialchars($p['nama_vendor'] ?? '-') ?>.
                       Isi jumlah barang yang benar-benar diterima.</p>
                </div>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="post">
                <div class="kartu">
                    <table>
                        <thead>
                            <tr>
                                <th>Barang</th>
                                <th class="angka">Dipesan</th>
                                <th class="angka">Harga Satuan</th>
                                <th style="width:160px;">Jumlah Diterima</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $it): ?>
                            <?php
                                $nilai = isset($_POST['terima'][$it['iddetail_pengadaan']])
                                       ? (int) $_POST['terima'][$it['iddetail_pengadaan']]
                                       : (int) $it['jumlah'];
                            ?>
                            <tr>
                                <td><?= htmlspecialchars($it['nama'] ?? '-') ?></td>
                                <td class="angka"><?= (int) $it['jumlah'] ?></td>
                                <td class="angka">Rp <?= number_format($it['harga_satuan'], 0, ',', '.') ?></td>
                                <td>
                                    <input type="number" name="terima[<?= (int) $it['iddetail_pengadaan'] ?>]"
                                           min="0" max="<?= (int) $it['jumlah'] ?>" value="<?= $nilai ?>">
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($items)): ?>
                            <tr><td colspan="4" class="kosong">Pengadaan ini tidak memiliki rincian barang.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <p>
                    <button type="submit" class="btn btn-utama">Simpan Penerimaan</button>
                    <a href="index.php" class="btn btn-batal">Batal</a>
                </p>
            </form>
        <?php endif; ?>
    </main>

</body>
</html>