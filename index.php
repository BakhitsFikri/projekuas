<?php
// index.php (root) - dashboard setelah login
require_once __DIR__ . '/config/auth.php';
cekAkses('dashboard');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard - Pengelolaan Barang</title>
    <style>
        body { margin: 0; font-family: Arial, Helvetica, sans-serif; background: #eef3f1; }
        header {
            display: flex; justify-content: space-between; align-items: center;
            padding: 14px 24px; background: #1f5f4a; color: #fff;
        }
        header a { color: #fff; }
        main { max-width: 800px; margin: 28px auto; padding: 0 16px; }
        .menu { display: flex; flex-wrap: wrap; gap: 14px; margin-top: 16px; }
        .menu a {
            display: block; min-width: 180px; padding: 18px; text-decoration: none; color: #1f5f4a;
            background: #fff; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,.07);
        }
        .menu a:hover { background: #e3efe9; }
    </style>
</head>
<body>
    <header>
        <strong>Pengelolaan Barang</strong>
        <span>
            <?= htmlspecialchars($_SESSION['username']) ?>
            (<?= htmlspecialchars($_SESSION['nama_role']) ?>)
            &nbsp;|&nbsp; <a href="<?= BASE_URL ?>logout.php">Keluar</a>
        </span>
    </header>

    <main>
        <h2>Selamat datang, <?= htmlspecialchars($_SESSION['username']) ?></h2>
        <p>Anda masuk sebagai <strong><?= htmlspecialchars($_SESSION['nama_role']) ?></strong>.</p>

        <div class="menu">
            <?php if (bolehAkses('barang')): ?>
                <a href="<?= BASE_URL ?>pages/barang/index.php">Data Barang</a>
            <?php endif; ?>
            <?php if (bolehAkses('pengadaan')): ?>
                <a href="<?= BASE_URL ?>pages/pengadaan/index.php">Pengadaan Barang</a>
            <?php endif; ?>
            <?php if (bolehAkses('penerimaan')): ?>
                <a href="<?= BASE_URL ?>pages/penerimaan/index.php">Penerimaan Barang</a>
            <?php endif; ?>
            <?php if (bolehAkses('penjualan')): ?>
                <a href="<?= BASE_URL ?>pages/penjualan/index.php">Penjualan</a>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>