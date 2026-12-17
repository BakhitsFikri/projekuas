<?php
require_once __DIR__ . '/../../config/auth.php';
cekAkses('pengadaan');

require_once __DIR__ . '/../../config/database.php';

$id = (int) ($_GET['id'] ?? 0);

// Pesan notifikasi
$pesan = $_SESSION['pesan'] ?? '';
unset($_SESSION['pesan']);

// Admin dan Supervisor dapat menyetujui pengadaan
$isApprover = in_array(
    (int) ($_SESSION['idrole'] ?? 0),
    [1, 5],
    true
);

// Token keamanan form
if (empty($_SESSION['csrf_pengadaan'])) {
    $_SESSION['csrf_pengadaan'] = bin2hex(random_bytes(32));
}

// =========================================
// PROSES PERSETUJUAN PENGADAAN
// =========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['setuju'])) {
    try {
        // Cek hak akses
        if (!$isApprover) {
            throw new Exception("Anda tidak berhak menyetujui pengadaan.");
        }

        // Validasi token
        if (!hash_equals(
            $_SESSION['csrf_pengadaan'],
            $_POST['csrf_token'] ?? ''
        )) {
            throw new Exception("Token keamanan tidak valid.");
        }

        $pdo->beginTransaction();

        // Pengadaan hanya dapat disetujui jika status masih P
        $stmtApprove = $pdo->prepare("
            UPDATE pengadaan
            SET status = 'S'
            WHERE idpengadaan = ?
              AND status = 'P'
        ");

        $stmtApprove->execute([$id]);

        if ($stmtApprove->rowCount() !== 1) {
            throw new Exception(
                "Pengadaan sudah disetujui atau tidak dapat diproses."
            );
        }

        $pdo->commit();

        $_SESSION['pesan'] =
            "Pengadaan #{$id} berhasil disetujui.";

        header("Location: detail.php?id=" . $id);
        exit;

    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        $_SESSION['pesan'] = "Gagal: " . $e->getMessage();

        header("Location: detail.php?id=" . $id);
        exit;
    }
}

// =========================================
// AMBIL DATA PENGADAAN
// =========================================
$stmt = $pdo->prepare("
    SELECT
        p.idpengadaan,
        p.`timestamp` AS tanggal,
        p.STATUS AS status_pengadaan,
        p.subtotal_nilai,
        p.ppn,
        p.total_nilai,
        v.nama_vendor,
        u.username
    FROM pengadaan p
    LEFT JOIN vendor v
        ON v.idvendor = p.vendor_idvendor
    LEFT JOIN `user` u
        ON u.iduser = p.user_iduser
    WHERE p.idpengadaan = ?
");

$stmt->execute([$id]);
$p = $stmt->fetch(PDO::FETCH_ASSOC);

// =========================================
// AMBIL DETAIL BARANG
// =========================================
$items = [];

if ($p) {
    $stmtItem = $pdo->prepare("
        SELECT
            b.nama,
            d.jumlah,
            d.harga_satuan,
            d.subtotal
        FROM detail_pengadaan d
        LEFT JOIN barang b
            ON b.idbarang = d.idbarang
        WHERE d.idpengadaan = ?
        ORDER BY d.iddetail_pengadaan
    ");

    $stmtItem->execute([$id]);
    $items = $stmtItem->fetchAll(PDO::FETCH_ASSOC);
}

// =========================================
// LABEL STATUS
// =========================================
function labelStatus($s) {
    if ($s === 'P') {
        return '<span class="badge proses">Pending</span>';
    }

    if ($s === 'S') {
        return '<span class="badge aktif">Setuju</span>';
    }

    return '<span class="badge nonaktif">'
        . htmlspecialchars((string) $s) .
        '</span>';
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Detail Pengadaan - Sistem Informasi</title>

    <link rel="stylesheet"
          href="<?= BASE_URL ?>assets/css/style.css">
</head>

<body>

<header class="atas">
    <span>
        <a href="index.php">&larr; Daftar Pengadaan</a>
    </span>

    <span>
        <?= htmlspecialchars($_SESSION['username']) ?>
        (<?= htmlspecialchars($_SESSION['nama_role']) ?>)
        &nbsp;|&nbsp;
        <a href="<?= BASE_URL ?>logout.php">Keluar</a>
    </span>
</header>

<main>

    <?php if ($pesan): ?>
        <div class="alert alert-sukses">
            <?= htmlspecialchars($pesan) ?>
        </div>
    <?php endif; ?>

    <?php if (!$p): ?>

        <div class="alert alert-error">
            Data pengadaan tidak ditemukan.
        </div>

        <a href="index.php" class="btn btn-batal">
            Kembali
        </a>

    <?php else: ?>

        <!-- JUDUL -->
        <div class="judul">
            <div>
                <h1>Pengadaan #<?= (int) $p['idpengadaan'] ?></h1>
                <p>Rincian barang yang dipesan.</p>
            </div>
        </div>

        <!-- INFORMASI PENGADAAN -->
        <div class="kartu isi">
            <div class="info">

                <div>
                    <small>Tanggal</small>
                    <?= $p['tanggal']
                        ? date('d/m/Y H:i', strtotime($p['tanggal']))
                        : '-' ?>
                </div>

                <div>
                    <small>Vendor</small>
                    <?= htmlspecialchars($p['nama_vendor'] ?? '-') ?>
                </div>

                <div>
                    <small>Dibuat oleh</small>
                    <?= htmlspecialchars($p['username'] ?? '-') ?>
                </div>

                <div>
                    <small>Status</small>
                    <?= labelStatus($p['status_pengadaan']) ?>
                </div>

            </div>
        </div>

        <!-- TABEL DETAIL BARANG -->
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

                        <td>
                            <?= htmlspecialchars($it['nama'] ?? '-') ?>
                        </td>

                        <td class="angka">
                            <?= (int) $it['jumlah'] ?>
                        </td>

                        <td class="angka">
                            Rp <?= number_format(
                                $it['harga_satuan'],
                                0,
                                ',',
                                '.'
                            ) ?>
                        </td>

                        <td class="angka">
                            Rp <?= number_format(
                                $it['subtotal'],
                                0,
                                ',',
                                '.'
                            ) ?>
                        </td>

                    </tr>
                    <?php endforeach; ?>

                    <?php if (empty($items)): ?>
                    <tr>
                        <td colspan="4" class="kosong">
                            Belum ada rincian barang.
                        </td>
                    </tr>
                    <?php endif; ?>

                </tbody>
            </table>
        </div>

        <!-- RINGKASAN PEMBAYARAN -->
        <div class="ringkasan">

            <div>
                <span>Subtotal</span>
                <span>
                    Rp <?= number_format(
                        $p['subtotal_nilai'],
                        0,
                        ',',
                        '.'
                    ) ?>
                </span>
            </div>

            <div>
                <span>PPN</span>
                <span>
                    Rp <?= number_format(
                        $p['ppn'],
                        0,
                        ',',
                        '.'
                    ) ?>
                </span>
            </div>

            <div class="total">
                <span>Total</span>
                <span>
                    Rp <?= number_format(
                        $p['total_nilai'],
                        0,
                        ',',
                '.') ?>
                </span>
            </div>

        </div>

        <!-- PERSETUJUAN ADMIN DAN SUPERVISOR -->
        <?php if (
            $isApprover &&
            $p['status_pengadaan'] === 'P'
        ): ?>

            <div style="margin-top:20px;">

                <form method="POST"
                      onsubmit="return confirm('Apakah Anda yakin ingin menyetujui pengadaan ini?')">

                    <input type="hidden"
                           name="csrf_token"
                           value="<?= htmlspecialchars(
                               $_SESSION['csrf_pengadaan']
                           ) ?>">

                    <button type="submit"
                            name="setuju"
                            value="1"
                            class="btn btn-utama">

                        Setujui Pengadaan

                    </button>

                </form>

            </div>

        <?php elseif (
            $isApprover &&
            $p['status_pengadaan'] === 'S'
        ): ?>

            <div class="alert alert-sukses"
                 style="margin-top:20px;">

                Pengadaan ini sudah disetujui.

            </div>

        <?php endif; ?>

    <?php endif; ?>

</main>

</body>
</html>
