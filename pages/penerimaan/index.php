<?php
require_once __DIR__ . '/../../config/auth.php';
cekAkses('penerimaan');

require_once __DIR__ . '/../../config/database.php';

$pesan = $_SESSION['pesan'] ?? '';
unset($_SESSION['pesan']);

// Pengadaan yang sudah disetujui dan belum diterima
$menunggu = $pdo->query(
    "SELECT p.idpengadaan, p.`timestamp` AS tanggal, p.total_nilai, v.nama_vendor, u.username
     FROM pengadaan p
     LEFT JOIN vendor v ON v.idvendor = p.vendor_idvendor
     LEFT JOIN `user` u ON u.iduser = p.user_iduser
     WHERE p.STATUS = 'S'
     AND NOT EXISTS (
        SELECT 1
        FROM penerimaan n
        WHERE n.idpengadaan = p.idpengadaan
     )
     ORDER BY p.idpengadaan ASC"
)->fetchAll(PDO::FETCH_ASSOC);

// Riwayat penerimaan
$riwayat = $pdo->query(
    "SELECT n.idpenerimaan, n.created_at, n.idpengadaan, v.nama_vendor, u.username,
            (SELECT COALESCE(SUM(jumlah_terima), 0)
             FROM detail_penerimaan
             WHERE idpenerimaan = n.idpenerimaan) AS total_qty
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

    <style>
        /* ==========================
           RESET & DASAR
        ========================== */
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, Helvetica, sans-serif;
            background: #edf3f0;
            color: #263548;
        }

        /* ==========================
           NAVBAR
        ========================== */
        .atas {
            width: 100%;
            min-height: 66px;
            padding: 0 35px;
            background: #1d604d;
            color: white;

            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
        }

        .atas span {
            font-size: 17px;
        }

        .atas a {
            color: white;
            text-decoration: none;
        }

        .atas a:hover {
            color: #d9f3e6;
        }

        /* ==========================
           MAIN CONTENT
        ========================== */
        main {
            max-width: 1400px;
            margin: 40px auto;
            padding: 0 30px;
        }

        /* ==========================
           JUDUL
        ========================== */
        .judul {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .judul h1 {
            margin: 0;
            color: #1d604d;
            font-size: 34px;
            font-weight: 700;
        }

        .judul p {
            margin-top: 10px;
            color: #64748b;
            font-size: 16px;
        }

        /* ==========================
           SECTION
        ========================== */
        .section-title {
            color: #1d604d;
            font-size: 23px;
            font-weight: 700;
            margin: 30px 0 18px;
        }

        /* ==========================
           ALERT
        ========================== */
        .alert {
            padding: 15px 18px;
            border-radius: 9px;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .alert-sukses {
            background: #d9f3e6;
            border: 1px solid #b8e5ce;
            color: #166534;
        }

        /* ==========================
           CARD TABLE
        ========================== */
        .kartu {
            background: #ffffff;
            border: 1px solid #e1ebe5;
            border-radius: 14px;
            box-shadow: 0 6px 22px rgba(31, 65, 52, 0.06);
            overflow: hidden;
            margin-bottom: 30px;
        }

        .table-wrap {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        /* ==========================
           TABLE HEADER
        ========================== */
        thead {
            background: #e3efe9;
        }

        thead th {
            padding: 17px 20px;
            text-align: left;
            color: #1d604d;
            font-size: 14px;
            font-weight: 700;
            white-space: nowrap;
            border-bottom: 1px solid #d6e5dd;
        }

        /* ==========================
           TABLE BODY
        ========================== */
        tbody td {
            padding: 16px 20px;
            font-size: 14px;
            color: #263548;
            border-bottom: 1px solid #e9efec;
            white-space: nowrap;
        }

        tbody tr:nth-child(even) {
            background: #f7faf8;
        }

        tbody tr:hover {
            background: #eaf3ee;
        }

        tbody tr:last-child td {
            border-bottom: none;
        }

        /* ==========================
           BUTTON
        ========================== */
        .btn {
            display: inline-flex;
            justify-content: center;
            align-items: center;
            padding: 9px 16px;
            border-radius: 7px;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            transition: 0.2s;
        }

        .btn-utama {
            background: #1d604d;
            color: #ffffff !important;
            border: 1px solid #1d604d;
        }

        .btn-utama:hover {
            background: #174d3e;
            border-color: #174d3e;
        }

        /* ==========================
           ANGKA
        ========================== */
        .angka {
            text-align: right;
        }

        /* ==========================
           DATA KOSONG
        ========================== */
        .kosong {
            text-align: center;
            padding: 35px !important;
            color: #94a3b8;
        }

        /* ==========================
           RESPONSIVE
        ========================== */
        @media (max-width: 768px) {
            .atas {
                padding: 15px;
                min-height: 60px;
            }

            .atas span {
                font-size: 13px;
            }

            main {
                margin: 25px auto;
                padding: 0 15px;
            }

            .judul h1 {
                font-size: 26px;
            }

            .judul p {
                font-size: 14px;
            }

            .section-title {
                font-size: 20px;
            }

            table {
                min-width: 800px;
            }

            thead th,
            tbody td {
                padding: 13px 15px;
            }
        }
    </style>
</head>

<body>

    <!-- NAVBAR -->
    <header class="atas">
        <span>
            <a href="<?= BASE_URL ?>index.php">&larr; Dashboard</a>
        </span>

        <span>
            <?= htmlspecialchars($_SESSION['username']) ?>
            (<?= htmlspecialchars($_SESSION['nama_role']) ?>)
            &nbsp;|&nbsp;
            <a href="<?= BASE_URL ?>logout.php">Keluar</a>
        </span>
    </header>

    <!-- MAIN -->
    <main>

        <!-- JUDUL -->
        <div class="judul">
            <div>
                <h1>Penerimaan Barang</h1>
                <p>Terima barang dari pengadaan yang sudah dipesan ke vendor.</p>
            </div>
        </div>

        <!-- PESAN -->
        <?php if ($pesan): ?>
            <div class="alert alert-sukses">
                <?= htmlspecialchars($pesan) ?>
            </div>
        <?php endif; ?>

        <!-- ==========================
             MENUNGGU DITERIMA
        ========================== -->
        <h2 class="section-title">Menunggu Diterima</h2>

        <div class="kartu">
            <div class="table-wrap">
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

                                <td>
                                    <?= $m['tanggal']
                                        ? date('d/m/Y H:i', strtotime($m['tanggal']))
                                        : '-' ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($m['nama_vendor'] ?? '-') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($m['username'] ?? '-') ?>
                                </td>

                                <td class="angka">
                                    Rp <?= number_format((float) $m['total_nilai'], 0, ',', '.') ?>
                                </td>

                                <td>
                                    <?php if (!baca_saja()): ?>
                                        <a
                                            href="terima.php?id=<?= (int) $m['idpengadaan'] ?>"
                                            class="btn btn-utama"
                                        >
                                            Terima
                                        </a>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                        <?php if (empty($menunggu)): ?>
                            <tr>
                                <td colspan="6" class="kosong">
                                    Tidak ada pengadaan yang menunggu diterima.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ==========================
             RIWAYAT PENERIMAAN
        ========================== -->
        <h2 class="section-title">Riwayat Penerimaan</h2>

        <div class="kartu">
            <div class="table-wrap">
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

                                <td>
                                    <?= $r['created_at']
                                        ? date('d/m/Y H:i', strtotime($r['created_at']))
                                        : '-' ?>
                                </td>

                                <td>#<?= (int) $r['idpengadaan'] ?></td>

                                <td>
                                    <?= htmlspecialchars($r['nama_vendor'] ?? '-') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($r['username'] ?? '-') ?>
                                </td>

                                <td class="angka">
                                    <?= (int) $r['total_qty'] ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                        <?php if (empty($riwayat)): ?>
                            <tr>
                                <td colspan="6" class="kosong">
                                    Belum ada penerimaan.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </main>

</body>
</html>
