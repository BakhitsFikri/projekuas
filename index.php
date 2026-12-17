
<?php
// index.php - Dashboard setelah login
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
        /* =========================
           DASAR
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
           HEADER
        ========================= */
        header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 18px 35px;
            background: #1d604d;
            color: #ffffff;
            min-height: 66px;
        }

        .brand {
            font-size: 20px;
            font-weight: 700;
        }

        .user-info {
            font-size: 15px;
        }

        header a {
            color: #ffffff;
            text-decoration: none;
        }

        header a:hover {
            color: #d9f3e6;
            text-decoration: underline;
        }

        /* =========================
           MAIN
        ========================= */
        main {
            width: 100%;
            max-width: 1200px;
            margin: 45px auto;
            padding: 0 30px;
        }

        /* =========================
           WELCOME
        ========================= */
        .welcome {
            margin-bottom: 35px;
        }

        .welcome h1 {
            margin: 0 0 12px;
            color: #1d604d;
            font-size: 32px;
            font-weight: 700;
        }

        .welcome p {
            margin: 0;
            color: #64748b;
            font-size: 17px;
        }

        /* =========================
           MENU GRID
        ========================= */
        .menu {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 22px;
            margin-top: 25px;
            padding: 0;
            list-style: none;
        }

        /* =========================
           MENU CARD
        ========================= */
        .menu a {
            display: flex;
            flex-direction: column;
            justify-content: center;

            min-height: 145px;
            padding: 26px;

            background: #ffffff;
            border: 1px solid #e0ebe5;
            border-radius: 15px;

            color: #1d604d;
            text-decoration: none;

            box-shadow: 0 4px 12px rgba(31, 65, 52, 0.05);
            transition: 0.2s ease;
        }

        .menu a:hover {
            background: #1d604d;
            color: #ffffff;
            transform: translateY(-4px);
            box-shadow: 0 8px 20px rgba(31, 65, 52, 0.13);
        }

        /* Judul menu */
        .menu-title {
            font-size: 20px;
            font-weight: 600;
            margin-bottom: 10px;
        }

        /* Deskripsi menu */
        .menu-desc {
            font-size: 14px;
            color: #82938b;
            line-height: 1.5;
        }

        .menu a:hover .menu-desc {
            color: #dcefe7;
        }

        /* =========================
           RESPONSIVE TABLET
        ========================= */
        @media (max-width: 900px) {
            main {
                max-width: 750px;
            }

            .menu {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        /* =========================
           RESPONSIVE HP
        ========================= */
        @media (max-width: 600px) {
            header {
                padding: 15px 18px;
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }

            .brand {
                font-size: 18px;
            }

            .user-info {
                font-size: 13px;
            }

            main {
                margin: 30px auto;
                padding: 0 18px;
            }

            .welcome h1 {
                font-size: 26px;
            }

            .welcome p {
                font-size: 15px;
            }

            .menu {
                grid-template-columns: 1fr;
                gap: 15px;
            }

            .menu a {
                min-height: 110px;
                padding: 22px;
            }

            .menu-title {
                font-size: 18px;
            }
        }
    </style>
</head>

<body>

    <!-- HEADER -->
    <header>
        <div class="brand">
            Pengelolaan Barang
        </div>

        <div class="user-info">
            <?= htmlspecialchars($_SESSION['username']) ?>
            (<?= htmlspecialchars($_SESSION['nama_role']) ?>)
            &nbsp; | &nbsp;
            <a href="<?= BASE_URL ?>logout.php">Keluar</a>
        </div>
    </header>

    <!-- MAIN -->
    <main>

        <!-- WELCOME -->
        <section class="welcome">
            <h1>Selamat datang, <?= htmlspecialchars($_SESSION['username']) ?></h1>

            <p>
                Anda masuk sebagai
                <strong><?= htmlspecialchars($_SESSION['nama_role']) ?></strong>.
            </p>
        </section>

        <!-- MENU DASHBOARD -->
        <div class="menu">

            <?php if (bolehAkses('barang')): ?>
                <a href="<?= BASE_URL ?>pages/barang/index.php">
                    <span class="menu-title">Data Barang</span>
                    <span class="menu-desc">
                        Kelola data barang, harga, dan status barang.
                    </span>
                </a>
            <?php endif; ?>

            <?php if (bolehAkses('pengadaan')): ?>
                <a href="<?= BASE_URL ?>pages/pengadaan/index.php">
                    <span class="menu-title">Pengadaan Barang</span>
                    <span class="menu-desc">
                        Kelola pemesanan barang kepada vendor.
                    </span>
                </a>
            <?php endif; ?>

            <?php if (bolehAkses('penerimaan')): ?>
                <a href="<?= BASE_URL ?>pages/penerimaan/index.php">
                    <span class="menu-title">Penerimaan Barang</span>
                    <span class="menu-desc">
                        Proses penerimaan barang dari vendor.
                    </span>
                </a>
            <?php endif; ?>

            <?php if (bolehAkses('penjualan')): ?>
                <a href="<?= BASE_URL ?>pages/penjualan/index.php">
                    <span class="menu-title">Penjualan</span>
                    <span class="menu-desc">
                        Catat dan kelola transaksi penjualan barang.
                    </span>
                </a>
            <?php endif; ?>

            <?php if (bolehAkses('kartu_stok')): ?>
                <a href="<?= BASE_URL ?>pages/kartu_stok/index.php">
                    <span class="menu-title">Kartu Stok</span>
                    <span class="menu-desc">
                        Lihat riwayat barang masuk, barang keluar, dan stok.
                    </span>
                </a>
            <?php endif; ?>

        </div>

    </main>

</body>
</html>
