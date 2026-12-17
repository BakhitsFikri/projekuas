<?php
require_once __DIR__ . '/../../config/auth.php';
wajibLogin();
cekAkses('kartu_stok');
require_once __DIR__ . '/../../config/database.php';

$cari = trim($_GET['cari'] ?? '');
$jenis = trim($_GET['jenis'] ?? '');
$tanggal = trim($_GET['tanggal'] ?? '');

if (!in_array($jenis, ['', 'P', 'J'], true)) {
    $jenis = '';
}

if ($tanggal !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
    $tanggal = '';
}

// Dropdown barang
$stmtBarang = $pdo->query("
    SELECT idbarang, nama
    FROM barang
    ORDER BY nama ASC
");
$daftarBarang = $stmtBarang->fetchAll(PDO::FETCH_ASSOC);

// Filter
$where = [];
$params = [];

if ($cari !== '') {
    $where[] = "b.nama LIKE ?";
    $params[] = "%$cari%";
}

if ($jenis !== '') {
    $where[] = "k.jenis_transaksi = ?";
    $params[] = $jenis;
}

if ($tanggal !== '') {
    $where[] = "DATE(k.created_at) = ?";
    $params[] = $tanggal;
}

$whereSQL = !empty($where)
    ? 'WHERE ' . implode(' AND ', $where)
    : '';

// Data kartu stok
$sql = "
    SELECT
        k.idkartu_stok,
        k.jenis_transaksi,
        k.masuk,
        k.keluar,
        k.stok,
        k.created_at,
        k.idtransaksi,
        b.idbarang,
        b.nama
    FROM kartu_stok k
    LEFT JOIN barang b ON b.idbarang = k.idbarang
    $whereSQL
    ORDER BY k.created_at DESC, k.idkartu_stok DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$dataKartu = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Ringkasan
$sqlRingkasan = "
    SELECT
        COUNT(*) AS jumlah_transaksi,
        COALESCE(SUM(k.masuk), 0) AS total_masuk,
        COALESCE(SUM(k.keluar), 0) AS total_keluar
    FROM kartu_stok k
    LEFT JOIN barang b ON b.idbarang = k.idbarang
    $whereSQL
";

$stmtRingkasan = $pdo->prepare($sqlRingkasan);
$stmtRingkasan->execute($params);
$ringkasan = $stmtRingkasan->fetch(PDO::FETCH_ASSOC);

// Total stok terbaru seluruh barang
$stmtTotalStok = $pdo->query("
    SELECT COALESCE(SUM(fn_stok_barang(idbarang)), 0)
    FROM barang
");
$totalStok = (int) $stmtTotalStok->fetchColumn();

function angka($nilai)
{
    return number_format((int)$nilai, 0, ',', '.');
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Kartu Stok</title>

<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">

<style>
/* ===============================
   KARTU STOK - TEMA HIJAU
================================ */

body {
    background: #edf3f0 !important;
    font-family: Arial, Helvetica, sans-serif;
    color: #173c32;
    margin: 0;
}

/* Navbar */
.ks-navbar {
    background: #1d604d;
    color: white;
    height: 66px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 35px;
    box-sizing: border-box;
}

.ks-navbar a {
    color: white;
    text-decoration: none;
}

.ks-navbar-left {
    font-size: 20px;
    font-weight: 500;
}

.ks-navbar-right {
    display: flex;
    align-items: center;
    gap: 12px;
    font-size: 18px;
}

/* Konten */
.ks-main {
    max-width: 1360px;
    margin: 40px auto;
    padding: 0 25px;
}

.ks-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    flex-wrap: wrap;
    margin-bottom: 25px;
}

.ks-heading h1 {
    margin: 0;
    font-size: 34px;
    color: #1d604d;
    font-weight: 700;
}

.ks-heading p {
    margin: 8px 0 0;
    color: #64748b;
    font-size: 17px;
}

/* Ringkasan */
.ks-summary {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
    margin-bottom: 25px;
}

.ks-summary-card {
    background: #fff;
    border-radius: 13px;
    padding: 22px 25px;
    box-shadow: 0 5px 20px rgba(31, 65, 52, 0.06);
    border: 1px solid #e0ebe5;
}

.ks-summary-card .label {
    color: #6b7280;
    font-size: 14px;
    margin-bottom: 12px;
}

.ks-summary-card .value {
    font-size: 30px;
    font-weight: 700;
    color: #1d604d;
}

.ks-summary-card .icon {
    font-size: 24px;
    margin-bottom: 12px;
}

/* Tabel */
.ks-table-card {
    background: white;
    border-radius: 15px;
    overflow: hidden;
    box-shadow: 0 6px 22px rgba(31, 65, 52, 0.07);
    border: 1px solid #e1ebe5;
}

.ks-table-header {
    padding: 22px;
    border-bottom: 1px solid #edf1ef;
}

.ks-table-header h3 {
    color: #1d604d;
    margin: 0;
    font-size: 21px;
}

.ks-filter {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
    margin-top: 20px;
}

.ks-filter input,
.ks-filter select {
    height: 43px;
    padding: 0 13px;
    border: 1px solid #d6e3dc;
    border-radius: 8px;
    outline: none;
    background: white;
    color: #334155;
    font-size: 14px;
    box-sizing: border-box;
}

.ks-filter input:focus,
.ks-filter select:focus {
    border-color: #1d604d;
    box-shadow: 0 0 0 3px rgba(29, 96, 77, .10);
}

.ks-filter .search {
    flex: 1;
    min-width: 220px;
}

.ks-button {
    border: none;
    background: #1d604d;
    color: white;
    border-radius: 8px;
    padding: 0 20px;
    height: 43px;
    font-size: 14px;
    cursor: pointer;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}

.ks-button:hover {
    background: #174d3e;
}

.ks-reset {
    height: 43px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 0 18px;
    border-radius: 8px;
    border: 1px solid #1d604d;
    color: #1d604d;
    text-decoration: none;
    box-sizing: border-box;
    font-size: 14px;
}

.ks-reset:hover {
    background: #edf6f1;
}

/* Tabel */
.ks-table-wrap {
    width: 100%;
    overflow-x: auto;
}

.ks-table {
    width: 100%;
    border-collapse: collapse;
    min-width: 950px;
}

.ks-table thead {
    background: #e3efe9;
}

.ks-table th {
    text-align: left;
    padding: 18px 22px;
    font-size: 16px;
    font-weight: 700;
    color: #1d604d;
    white-space: nowrap;
}

.ks-table td {
    padding: 18px 22px;
    font-size: 15px;
    border-bottom: 1px solid #e9efec;
    color: #263548;
    white-space: nowrap;
}

.ks-table tbody tr:hover {
    background: #f6faf8;
}

.ks-table tbody tr:last-child td {
    border-bottom: none;
}

/* Badge */
.ks-badge {
    display: inline-block;
    padding: 6px 13px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
}

.ks-masuk {
    color: #16764a;
    background: #d9f3e6;
}

.ks-keluar {
    color: #c62828;
    background: #fee2e2;
}

/* Angka */
.ks-in {
    color: #16804c;
    font-weight: 600;
}

.ks-out {
    color: #dc2626;
    font-weight: 600;
}

.ks-stock {
    font-weight: 700;
    color: #1d604d;
}

/* Empty */
.ks-empty {
    text-align: center;
    padding: 45px !important;
    color: #87948d !important;
}

/* Footer */
.ks-footer {
    padding: 17px 22px;
    font-size: 13px;
    color: #83918a;
    border-top: 1px solid #edf1ef;
}

/* Responsive */
@media (max-width: 768px) {
    .ks-navbar {
        padding: 0 18px;
    }

    .ks-navbar-right {
        font-size: 13px;
    }

    .ks-main {
        margin-top: 25px;
        padding: 0 15px;
    }

    .ks-heading h1 {
        font-size: 26px;
    }

    .ks-summary {
        grid-template-columns: 1fr;
    }

    .ks-filter {
        flex-direction: column;
    }

    .ks-filter input,
    .ks-filter select,
    .ks-filter button,
    .ks-filter a {
        width: 100%;
    }
}
</style>
</head>

<body>

<!-- Navbar -->
<nav class="ks-navbar">
    <div class="ks-navbar-left">
        <a href="<?= BASE_URL ?>index.php">← Dashboard</a>
    </div>

    <div class="ks-navbar-right">
        <span>
            <?= htmlspecialchars($_SESSION['username'] ?? 'User') ?>
            (<?= htmlspecialchars($_SESSION['nama_role'] ?? 'Role') ?>)
        </span>

        <span>|</span>

        <a href="<?= BASE_URL ?>logout.php">Keluar</a>
    </div>
</nav>

<!-- Konten -->
<main class="ks-main">

    <div class="ks-heading">
        <div>
            <h1>Manajemen Kartu Stok</h1>
            <p>Halaman riwayat pergerakan stok barang.</p>
        </div>
    </div>

    <!-- Ringkasan -->
    <div class="ks-summary">

        <div class="ks-summary-card">
            <div class="icon">📦</div>
            <div class="label">Total Stok Barang</div>
            <div class="value"><?= angka($totalStok) ?></div>
        </div>

        <div class="ks-summary-card">
            <div class="icon">📥</div>
            <div class="label">Total Barang Masuk</div>
            <div class="value"><?= angka($ringkasan['total_masuk']) ?></div>
        </div>

        <div class="ks-summary-card">
            <div class="icon">📤</div>
            <div class="label">Total Barang Keluar</div>
            <div class="value"><?= angka($ringkasan['total_keluar']) ?></div>
        </div>

    </div>

    <!-- Tabel Kartu Stok -->
    <section class="ks-table-card">

        <div class="ks-table-header">

            <h3>Riwayat Kartu Stok</h3>

            <form method="GET" class="ks-filter">

                <input
                    type="text"
                    name="cari"
                    class="search"
                    placeholder="Cari nama barang..."
                    value="<?= htmlspecialchars($cari) ?>"
                >

                <select name="jenis">
                    <option value="">Semua Transaksi</option>
                    <option value="P" <?= $jenis === 'P' ? 'selected' : '' ?>>
                        Barang Masuk
                    </option>
                    <option value="J" <?= $jenis === 'J' ? 'selected' : '' ?>>
                        Barang Keluar
                    </option>
                </select>

                <input
                    type="date"
                    name="tanggal"
                    value="<?= htmlspecialchars($tanggal) ?>"
                >

                <button type="submit" class="ks-button">Cari</button>

                <a href="<?= BASE_URL ?>pages/kartu_stok/index.php"
                   class="ks-reset">Reset</a>

            </form>

        </div>

        <div class="ks-table-wrap">

            <table class="ks-table">

                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Tanggal</th>
                        <th>Nama Barang</th>
                        <th>Transaksi</th>
                        <th>ID Transaksi</th>
                        <th>Masuk</th>
                        <th>Keluar</th>
                        <th>Stok Akhir</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (!empty($dataKartu)): ?>

                    <?php foreach ($dataKartu as $row): ?>
                    <tr>

                        <td><?= (int)$row['idkartu_stok'] ?></td>

                        <td>
                            <?= htmlspecialchars(
                                date('d/m/Y H:i', strtotime($row['created_at']))
                            ) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($row['nama'] ?? 'Barang tidak ditemukan') ?>
                        </td>

                        <td>
                            <?php if ($row['jenis_transaksi'] === 'P'): ?>

                                <span class="ks-badge ks-masuk">
                                    Barang Masuk
                                </span>

                            <?php elseif ($row['jenis_transaksi'] === 'J'): ?>

                                <span class="ks-badge ks-keluar">
                                    Barang Keluar
                                </span>

                            <?php else: ?>

                                <?= htmlspecialchars($row['jenis_transaksi']) ?>

                            <?php endif; ?>
                        </td>

                        <td>#<?= htmlspecialchars((string)$row['idtransaksi']) ?></td>

                        <td>
                            <span class="ks-in">
                                +<?= angka($row['masuk']) ?>
                            </span>
                        </td>

                        <td>
                            <span class="ks-out">
                                -<?= angka($row['keluar']) ?>
                            </span>
                        </td>

                        <td>
                            <span class="ks-stock">
                                <?= angka($row['stok']) ?>
                            </span>
                        </td>

                    </tr>
                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="8" class="ks-empty">
                            Data kartu stok belum tersedia.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

        <div class="ks-footer">
            Total <?= count($dataKartu) ?> riwayat transaksi stok ditemukan.
        </div>

    </section>

</main>

</body>
</html>
