<?php
require_once __DIR__ . '/../../config/auth.php';
cekAkses('barang');

require_once __DIR__ . '/../../config/database.php';

// Mengambil data barang dan nama satuannya
$sql = "SELECT barang.*, satuan.nama_satuan
        FROM barang
        LEFT JOIN satuan
        ON barang.idsatuan = satuan.idsatuan
        ORDER BY barang.idbarang ASC";

$stmt = $pdo->query($sql);
$barang = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Data Barang - Sistem Informasi</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: Arial, Helvetica, sans-serif; background: #eef3f1; color: #223; }

        header {
            display: flex; justify-content: space-between; align-items: center;
            padding: 14px 24px; background: #1f5f4a; color: #fff;
        }
        header a { color: #fff; text-decoration: none; }
        header a:hover { text-decoration: underline; }

        main { max-width: 1000px; margin: 28px auto; padding: 0 16px; }

        .judul { display: flex; justify-content: space-between; align-items: flex-end;
                 flex-wrap: wrap; gap: 12px; margin-bottom: 18px; }
        .judul h1 { margin: 0; font-size: 24px; color: #1f5f4a; }
        .judul p { margin: 4px 0 0; font-size: 14px; color: #667; }

        .btn {
            display: inline-block; padding: 9px 16px; font-size: 14px; text-decoration: none;
            border-radius: 6px; border: 1px solid transparent; cursor: pointer;
        }
        .btn-utama { background: #1f5f4a; color: #fff; }
        .btn-utama:hover { background: #17493a; }
        .btn-edit  { padding: 5px 12px; font-size: 13px; color: #1f5f4a; border-color: #1f5f4a; background: #fff; }
        .btn-edit:hover  { background: #e3efe9; }
        .btn-hapus { padding: 5px 12px; font-size: 13px; color: #b42318; border-color: #b42318; background: #fff; }
        .btn-hapus:hover { background: #fdecec; }

        .kartu {
            background: #fff; border-radius: 10px; box-shadow: 0 4px 18px rgba(0,0,0,.08);
            overflow-x: auto;
        }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        thead th {
            text-align: left; padding: 13px 16px; background: #e3efe9; color: #1f5f4a;
            white-space: nowrap;
        }
        tbody td { padding: 12px 16px; border-top: 1px solid #edf1ef; white-space: nowrap; }
        tbody tr:hover { background: #f6faf8; }
        td.angka, th.angka { text-align: right; }
        td.aksi { display: flex; gap: 8px; }

        .badge { display: inline-block; padding: 3px 10px; font-size: 12px; border-radius: 999px; }
        .aktif { background: #dcf3e7; color: #1a6b46; }
        .nonaktif { background: #f1f1f1; color: #666; }

        .kosong { padding: 32px; text-align: center; color: #667; }
    </style>
</head>
<body>

    <header>
        <span>
            <a href="<?= BASE_URL ?>index.php">&larr; Dashboard</a>
        </span>
        <span>
            <?= htmlspecialchars($_SESSION['username']) ?>
            (<?= htmlspecialchars($_SESSION['nama_role']) ?>)
            &nbsp;|&nbsp; <a href="<?= BASE_URL ?>logout.php">Keluar</a>
        </span>
    </header>

    <main>
        <div class="judul">
            <div>
                <h1>Manajemen Data Barang</h1>
                <p>Halaman pengelolaan data barang.</p>
            </div>
            <?php if (!baca_saja()): ?>
                <a href="tambah.php" class="btn btn-utama">+ Tambah Barang</a>
            <?php endif; ?>
        </div>

        <div class="kartu">
            <table>
                <thead>
                    <tr>
                        <th>ID Barang</th>
                        <th>Jenis</th>
                        <th>Nama Barang</th>
                        <th>Satuan</th>
                        <th>Status</th>
                        <th class="angka">Harga</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($barang as $b): ?>
                    <tr>
                        <td><?= htmlspecialchars($b['idbarang']) ?></td>
                        <td><?= htmlspecialchars($b['jenis']) ?></td>
                        <td><?= htmlspecialchars($b['nama']) ?></td>
                        <td><?= htmlspecialchars($b['nama_satuan'] ?? '-') ?></td>
                        <td>
                            <?php if ($b['STATUS'] == 1): ?>
                                <span class="badge aktif">Aktif</span>
                            <?php else: ?>
                                <span class="badge nonaktif">Tidak Aktif</span>
                            <?php endif; ?>
                        </td>
                        <td class="angka">Rp <?= number_format($b['harga'], 0, ',', '.') ?></td>
                        <td class="aksi">
                            <?php if (!baca_saja()): ?>
                                <a href="edit.php?id=<?= $b['idbarang'] ?>" class="btn btn-edit">Edit</a>
                                <a href="hapus.php?id=<?= $b['idbarang'] ?>" class="btn btn-hapus"
                                   onclick="return confirm('Yakin ingin menghapus barang ini?')">Hapus</a>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>

                    <?php if (empty($barang)): ?>
                    <tr>
                        <td colspan="7" class="kosong">Belum ada data barang.</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>

</body>
</html>