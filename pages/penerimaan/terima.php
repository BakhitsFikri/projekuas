<?php
require_once __DIR__ . '/../../config/auth.php';
cekAkses('penerimaan');

if (baca_saja()) {
    die("Anda hanya memiliki akses baca.");
}

require_once __DIR__ . '/../../config/database.php';

$idpengadaan = (int) ($_GET['id'] ?? 0);

// =========================================
// TOKEN KEAMANAN
// =========================================
if (empty($_SESSION['csrf_penerimaan'])) {
    $_SESSION['csrf_penerimaan'] = bin2hex(random_bytes(32));
}

// =========================================
// AMBIL DATA PENGADAAN
// =========================================
$stmt = $pdo->prepare("
    SELECT
        p.idpengadaan,
        p.`timestamp`,
        p.total_nilai,
        p.status,
        v.nama_vendor
    FROM pengadaan p
    LEFT JOIN vendor v
        ON v.idvendor = p.vendor_idvendor
    WHERE p.idpengadaan = ?
");

$stmt->execute([$idpengadaan]);
$pengadaan = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$pengadaan) {
    die("Pengadaan tidak ditemukan.");
}

// =========================================
// AMBIL DETAIL BARANG PENGADAAN
// =========================================
$stmt = $pdo->prepare("
    SELECT
        dp.idbarang,
        b.nama,
        dp.jumlah,
        dp.harga_satuan,
        dp.subtotal
    FROM detail_pengadaan dp
    LEFT JOIN barang b
        ON b.idbarang = dp.idbarang
    WHERE dp.idpengadaan = ?
    ORDER BY dp.iddetail_pengadaan
");

$stmt->execute([$idpengadaan]);
$detail = $stmt->fetchAll(PDO::FETCH_ASSOC);

// =========================================
// CEK APAKAH SUDAH PERNAH DITERIMA
// =========================================
$stmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM penerimaan
    WHERE idpengadaan = ?
");

$stmt->execute([$idpengadaan]);
$sudahDiterima = (int) $stmt->fetchColumn() > 0;

// =========================================
// PROSES PENERIMAAN
// =========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {

        // Validasi token keamanan
        if (!hash_equals(
            $_SESSION['csrf_penerimaan'],
            $_POST['csrf_token'] ?? ''
        )) {
            throw new Exception("Token keamanan tidak valid.");
        }

        // Pengadaan harus sudah disetujui
        if ($pengadaan['status'] !== 'S') {
            throw new Exception(
                "Pengadaan belum disetujui. Status harus Setuju."
            );
        }

        // Cegah penerimaan ganda
        if ($sudahDiterima) {
            throw new Exception(
                "Pengadaan ini sudah pernah diterima."
            );
        }

        // Cegah detail kosong
        if (empty($detail)) {
            throw new Exception(
                "Detail pengadaan kosong, tidak dapat diproses."
            );
        }

        $pdo->beginTransaction();

        $stmtSP = $pdo->prepare("
            CALL sp_proses_penerimaan(?, ?)
        ");

        $stmtSP->execute([
            $idpengadaan,
            (int) $_SESSION['iduser']
        ]);

        // Ambil hasil SP
        $hasil = $stmtSP->fetch(PDO::FETCH_ASSOC);

        // Bersihkan result set CALL agar koneksi PDO
        // dapat digunakan kembali
        while ($stmtSP->nextRowset()) {
            // Kosongkan result set berikutnya
        }

        $stmtSP->closeCursor();

        // Validasi hasil Stored Procedure
        if (
            !$hasil ||
            ($hasil['pesan'] ?? '') !==
            'Penerimaan berhasil diproses'
        ) {
            throw new Exception(
                $hasil['pesan'] ??
                "Stored Procedure gagal memproses penerimaan."
            );
        }

        // Simpan transaksi
        $pdo->commit();

        $_SESSION['pesan'] =
            "Penerimaan pengadaan #{$idpengadaan} berhasil diproses.";

        header("Location: index.php");
        exit;

    } catch (Throwable $e) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        $_SESSION['pesan'] =
            "Gagal memproses penerimaan: " . $e->getMessage();

        header("Location: index.php");
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Konfirmasi Penerimaan</title>

    <link rel="stylesheet"
          href="<?= BASE_URL ?>assets/css/style.css">
</head>

<body>

<header class="atas">
    <span>
        <a href="index.php">&larr; Kembali ke Penerimaan</a>
    </span>

    <span>
        <?= htmlspecialchars($_SESSION['username']) ?>
        (<?= htmlspecialchars($_SESSION['nama_role']) ?>)
        &nbsp;|&nbsp;
        <a href="<?= BASE_URL ?>logout.php">Keluar</a>
    </span>
</header>

<main>

    <div class="judul">
        <div>
            <h1>Konfirmasi Penerimaan Barang</h1>
            <p>Periksa barang sebelum memproses penerimaan.</p>
        </div>
    </div>

    <!-- INFORMASI PENGADAAN -->
    <div class="kartu isi">

        <div class="info">

            <div>
                <small>ID Pengadaan</small>
                #<?= (int) $pengadaan['idpengadaan'] ?>
            </div>

            <div>
                <small>Vendor</small>
                <?= htmlspecialchars(
                    $pengadaan['nama_vendor'] ?? '-'
                ) ?>
            </div>

            <div>
                <small>Tanggal Pengadaan</small>
                <?= htmlspecialchars(
                    (string) $pengadaan['timestamp']
                ) ?>
            </div>

            <div>
                <small>Status</small>

                <?php if ($pengadaan['status'] === 'S'): ?>
                    <span class="badge aktif">Setuju</span>
                <?php else: ?>
                    <span class="badge proses">Pending</span>
                <?php endif; ?>

            </div>

        </div>

        <div style="margin-top:20px;">
            <strong>Total Pengadaan:</strong>

            Rp <?= number_format(
                (float) $pengadaan['total_nilai'],
                0,
                ',',
                '.'
            ) ?>
        </div>

    </div>

    <!-- DAFTAR BARANG -->
    <div class="kartu">

        <h3>Daftar Barang yang Akan Diterima</h3>

        <table>
            <thead>
                <tr>
                    <th>No.</th>
                    <th>Nama Barang</th>
                    <th class="angka">Jumlah</th>
                    <th class="angka">Harga Satuan</th>
                    <th class="angka">Subtotal</th>
                </tr>
            </thead>

            <tbody>

                <?php foreach ($detail as $i => $d): ?>

                    <tr>
                        <td><?= $i + 1 ?></td>

                        <td>
                            <?= htmlspecialchars($d['nama'] ?? '-') ?>
                        </td>

                        <td class="angka">
                            <?= number_format(
                                (int) $d['jumlah'],
                                0,
                                ',',
                                '.'
                            ) ?>
                        </td>

                        <td class="angka">
                            Rp <?= number_format(
                                (float) $d['harga_satuan'],
                                0,
                                ',',
                                '.'
                            ) ?>
                        </td>

                        <td class="angka">
                            Rp <?= number_format(
                                (float) $d['subtotal'],
                                0,
                                ',',
                                '.'
                            ) ?>
                        </td>
                    </tr>

                <?php endforeach; ?>

                <?php if (empty($detail)): ?>

                    <tr>
                        <td colspan="5" class="kosong">
                            Tidak ada detail barang pengadaan.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>
        </table>

    </div>

    <!-- INFORMASI PROSES -->
    <div class="alert alert-sukses">
        Seluruh barang akan diterima sesuai jumlah pesanan.
        Stok akan dicatat otomatis oleh Trigger database
        setelah penerimaan berhasil diproses.
    </div>

    <!-- TOMBOL PROSES -->
    <?php if ($sudahDiterima): ?>

        <div class="alert alert-error">
            Pengadaan ini sudah pernah diterima.
        </div>

        <a href="index.php" class="btn btn-batal">
            Kembali
        </a>

    <?php elseif ($pengadaan['status'] !== 'S'): ?>

        <div class="alert alert-error">
            Pengadaan masih Pending dan belum dapat diterima.
            Pengadaan harus disetujui terlebih dahulu.
        </div>

        <a href="index.php" class="btn btn-batal">
            Kembali
        </a>

    <?php elseif (empty($detail)): ?>

        <div class="alert alert-error">
            Detail pengadaan kosong. Penerimaan tidak dapat diproses.
        </div>

        <a href="index.php" class="btn btn-batal">
            Kembali
        </a>

    <?php else: ?>

        <div style="display:flex; gap:10px; flex-wrap:wrap;">

            <form method="POST"
                  onsubmit="return confirm('Yakin ingin menerima SELURUH barang sesuai pesanan? Stok akan bertambah otomatis.')">

                <input type="hidden"
                       name="csrf_token"
                       value="<?= htmlspecialchars(
                           $_SESSION['csrf_penerimaan']
                       ) ?>">

                <button type="submit" class="btn btn-utama">
                    Konfirmasi Penerimaan
                </button>

            </form>

            <a href="index.php" class="btn btn-batal">
                Batal
            </a>

        </div>

    <?php endif; ?>

</main>

</body>
</html>
