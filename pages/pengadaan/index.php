<?php
require_once __DIR__ . '/../../config/auth.php';
cekAkses('pengadaan');
wajibLogin();

require_once __DIR__ . '/../../config/database.php';

$pesan = $_SESSION['pesan'] ?? '';
unset($_SESSION['pesan']);

$sql = "SELECT
            p.idpengadaan,
            p.`timestamp` AS tanggal,
            p.status AS status_pengadaan,
            p.total_nilai,
            v.nama_vendor,
            u.username
        FROM pengadaan p
        LEFT JOIN vendor v ON v.idvendor = p.vendor_idvendor
        LEFT JOIN `user` u ON u.iduser = p.user_iduser
        ORDER BY p.idpengadaan DESC";

$daftar = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

function labelStatus($s)
{
    if ($s === 'P') {
        return '<span class="badge pending">Pending</span>';
    }

    if ($s === 'S') {
        return '<span class="badge setuju">Setuju</span>';
    }

    return '<span class="badge nonaktif">'
        . htmlspecialchars((string) $s)
        . '</span>';
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Pengadaan Barang</title>

    <style>
        /* =========================
           RESET & DASAR
        ========================= */
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, Helvetica, sans-serif;
            background: #edf3f0;
            color: #263548;
        }

        /* =========================
           NAVBAR
        ========================= */
        .atas {
            width: 100%;
            min-height: 66px;
            padding: 0 35px;
            background: #1d604d;
            color: #ffffff;

            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
        }

        .atas span {
            font-size: 18px;
        }

        .atas a {
            color: #ffffff;
            text-decoration: none;
        }

        .atas a:hover {
            color: #d9f3e6;
        }

        /* =========================
           MAIN CONTENT
        ========================= */
        main {
            max-width: 1400px;
            margin: 40px auto;
            padding: 0 30px;
        }

        /* =========================
           JUDUL
        ========================= */
        .judul {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            flex-wrap: wrap;
            margin-bottom: 25px;
        }

        .judul h1 {
            margin: 0;
            color: #1d604d;
            font-size: 34px;
            font-weight: 700;
        }

        .judul p {
            margin: 8px 0 0;
            color: #64748b;
            font-size: 17px;
        }

        /* =========================
           BUTTON
        ========================= */
        .btn {
            display: inline-flex;
            justify-content: center;
            align-items: center;
            padding: 11px 19px;
            border-radius: 8px;
            font-size: 14px;
            text-decoration: none;
            transition: 0.2s;
            cursor: pointer;
        }

        .btn-utama {
            background: #1d604d;
            color: #ffffff;
            border: 1px solid #1d604d;
            font-weight: 600;
        }

        .btn-utama:hover {
            background: #174d3e;
            border-color: #174d3e;
        }

        .btn-garis {
            background: #ffffff;
            color: #1d604d;
            border: 1px solid #1d604d;
        }

        .btn-garis:hover {
            background: #e3efe9;
        }

        /* =========================
           ALERT
        ========================= */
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

        /* =========================
           TABLE CARD
        ========================= */
        .kartu {
            background: #ffffff;
            border: 1px solid #e1ebe5;
            border-radius: 14px;
            box-shadow: 0 6px 22px rgba(31, 65, 52, 0.06);
            overflow: hidden;
        }

        .table-wrap {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 950px;
        }

        /* Header tabel */
        thead {
            background: #e3efe9;
        }

        thead th {
            padding: 18px 20px;
            text-align: left;
            color: #1d604d;
            font-size: 15px;
            font-weight: 700;
            white-space: nowrap;
            border-bottom: 1px solid #d6e5dd;
        }

        /* Body tabel */
        tbody td {
            padding: 17px 20px;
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

        /* =========================
           STATUS BADGE
        ========================= */
        .badge {
            display: inline-block;
            padding: 6px 13px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .badge.setuju {
            background: #d9f3e6;
            color: #16764a;
        }

        .badge.pending {
            background: #fff1d6;
            color: #a16207;
        }

        .badge.nonaktif {
            background: #e5e7eb;
            color: #475569;
        }

        /* =========================
           TOTAL
        ========================= */
        .angka {
            text-align: right;
        }

        /* =========================
           EMPTY DATA
        ========================= */
        .kosong {
            text-align: center;
            padding: 35px !important;
            color: #94a3b8;
        }

        /* =========================
           RESPONSIVE
        ========================= */
        @media (max-width: 768px) {
            .atas {
                padding: 15px 18px;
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

            .judul {
                align-items: flex-start;
            }

            .btn-utama {
                width: 100%;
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
            <?= htmlspecialchars($_SESSION['username'] ?? 'User') ?>
            (<?= htmlspecialchars($_SESSION['nama_role'] ?? 'Role') ?>)
            &nbsp;|&nbsp;
            <a href="<?= BASE_URL ?>logout.php">Keluar</a>
        </span>
    </header>

    <!-- MAIN CONTENT -->
    <main>

        <!-- JUDUL -->
        <div class="judul">
            <div>
                <h1>Pengadaan Barang</h1>
                <p>Daftar pemesanan barang ke vendor.</p>
            </div>

            <?php if (!baca_saja()): ?>
                <a href="tambah.php" class="btn btn-utama">
                    + Buat Pengadaan
                </a>
            <?php endif; ?>
        </div>

        <!-- NOTIFIKASI -->
        <?php if ($pesan): ?>
            <div class="alert alert-sukses">
                <?= htmlspecialchars($pesan) ?>
            </div>
        <?php endif; ?>

        <!-- TABEL PENGADAAN -->
        <div class="kartu">
            <div class="table-wrap">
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
                                <td>
                                    #<?= htmlspecialchars((string) $d['idpengadaan']) ?>
                                </td>

                                <td>
                                    <?= $d['tanggal']
                                        ? date('d/m/Y H:i', strtotime($d['tanggal']))
                                        : '-' ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($d['nama_vendor'] ?? '-') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($d['username'] ?? '-') ?>
                                </td>

                                <td>
                                    <?= labelStatus($d['status_pengadaan']) ?>
                                </td>

                                <td class="angka">
                                    Rp <?= number_format((float) $d['total_nilai'], 0, ',', '.') ?>
                                </td>

                                <td>
                                    <a
                                        href="detail.php?id=<?= (int) $d['idpengadaan'] ?>"
                                        class="btn btn-garis"
                                    >
                                        Detail
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                        <?php if (empty($daftar)): ?>
                            <tr>
                                <td colspan="7" class="kosong">
                                    Belum ada data pengadaan.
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
