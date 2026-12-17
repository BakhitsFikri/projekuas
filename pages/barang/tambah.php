<?php
require_once __DIR__ . '/../../config/database.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $idbarang = trim($_POST['idbarang']);
    $jenis    = trim($_POST['jenis']);
    $nama     = trim($_POST['nama']);
    $idsatuan = $_POST['idsatuan'] !== ''
        ? $_POST['idsatuan']
        : null;
    $status   = $_POST['status'];
    $harga    = $_POST['harga'];

    if (
        $idbarang === '' || $jenis === '' || $nama === '' ||
        $status === '' || $harga === ''
    ) {
        $error = 'Semua data wajib diisi kecuali satuan.';

    } elseif (
        !ctype_digit($idbarang) ||
        !ctype_digit($harga) ||
        ($idsatuan !== null && !ctype_digit($idsatuan))
    ) {
        $error = 'ID, harga, dan satuan harus berupa angka.';

    } elseif (
        !in_array($jenis, ['M', 'B', 'K'], true) ||
        !in_array($status, ['0', '1'], true)
    ) {
        $error = 'Jenis atau status tidak valid.';

    } else {
        try {
            $sql = "INSERT INTO barang
                    (idbarang, jenis, nama, idsatuan, status, harga)
                    VALUES
                    (:idbarang, :jenis, :nama, :idsatuan, :status, :harga)";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                ':idbarang' => $idbarang,
                ':jenis'    => $jenis,
                ':nama'     => $nama,
                ':idsatuan' => $idsatuan,
                ':status'   => $status,
                ':harga'    => $harga
            ]);

            header('Location: index.php');
            exit;

        } catch (PDOException $e) {
            $error = 'Gagal menyimpan data. Pastikan ID barang belum digunakan dan satuan tersedia.';
        }
    }
}

$satuan = $pdo->query(
    "SELECT * FROM satuan ORDER BY idsatuan"
)->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Barang</title>

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: Arial, sans-serif;
        }

        body {
            background: #f3f6f5;
            color: #333;
            min-height: 100vh;
        }

        .navbar {
            background: #1d604d;
            color: white;
            padding: 20px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .navbar h2 {
            font-size: 21px;
        }

        .navbar a {
            color: white;
            text-decoration: none;
            font-size: 14px;
        }

        .container {
            max-width: 750px;
            margin: 45px auto;
            padding: 0 20px;
        }

        .card {
            background: white;
            border-radius: 12px;
            padding: 35px;
            box-shadow: 0 4px 18px rgba(0,0,0,0.06);
        }

        .judul {
            margin-bottom: 28px;
            border-bottom: 1px solid #eee;
            padding-bottom: 20px;
        }

        .judul h1 {
            color: #1d604d;
            font-size: 26px;
            margin-bottom: 8px;
        }

        .judul p {
            color: #777;
            font-size: 14px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            font-size: 14px;
            font-weight: bold;
            margin-bottom: 9px;
            color: #444;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid #d6dedb;
            border-radius: 7px;
            font-size: 14px;
            outline: none;
            background: white;
        }

        .form-group input:focus,
        .form-group select:focus {
            border-color: #1d604d;
            box-shadow: 0 0 0 3px rgba(29,96,77,0.1);
        }

        .alert {
            padding: 13px 15px;
            border-radius: 7px;
            margin-bottom: 20px;
            font-size: 14px;
            background: #fdeaea;
            color: #b42318;
        }

        .tombol {
            display: flex;
            gap: 12px;
            margin-top: 28px;
        }

        .btn {
            border: none;
            border-radius: 7px;
            padding: 12px 22px;
            font-size: 14px;
            font-weight: bold;
            text-decoration: none;
            cursor: pointer;
            transition: 0.2s;
        }

        .btn-simpan {
            background: #1d604d;
            color: white;
        }

        .btn-simpan:hover {
            background: #164b3c;
        }

        .btn-kembali {
            background: #e9efec;
            color: #1d604d;
        }

        .btn-kembali:hover {
            background: #dce6e1;
        }

        @media (max-width: 600px) {
            .navbar {
                padding: 18px 20px;
            }

            .container {
                margin: 25px auto;
            }

            .card {
                padding: 23px 18px;
            }

            .tombol {
                flex-direction: column;
            }

            .btn {
                text-align: center;
            }
        }
    </style>
</head>

<body>

    <div class="navbar">
        <h2>PROJEK UAS</h2>
        <a href="index.php">Kembali ke Data Barang</a>
    </div>

    <div class="container">

        <div class="card">

            <div class="judul">
                <h1>Tambah Barang</h1>
                <p>Silakan isi informasi barang yang ingin ditambahkan.</p>
            </div>

            <?php if ($error): ?>
                <div class="alert">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST">

                <div class="form-group">
                    <label>ID Barang</label>
                    <input
                        type="number"
                        name="idbarang"
                        placeholder="Masukkan ID barang"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Jenis Barang</label>
                    <select name="jenis" required>
                        <option value="">-- Pilih Jenis --</option>
                        <option value="M">M</option>
                        <option value="B">B</option>
                        <option value="K">K</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Nama Barang</label>
                    <input
                        type="text"
                        name="nama"
                        maxlength="45"
                        placeholder="Masukkan nama barang"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Satuan</label>
                    <select name="idsatuan">
                        <option value="">-- Pilih Satuan --</option>

                        <?php foreach ($satuan as $s): ?>
                            <option value="<?= htmlspecialchars($s['idsatuan']) ?>">
                                <?= htmlspecialchars($s['nama_satuan']) ?>
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="form-group">
                    <label>Status</label>
                    <select name="status" required>
                        <option value="1">Aktif</option>
                        <option value="0">Tidak Aktif</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Harga Barang</label>
                    <input
                        type="number"
                        name="harga"
                        min="0"
                        placeholder="Masukkan harga barang"
                        required
                    >
                </div>

                <div class="tombol">
                    <button type="submit" class="btn btn-simpan">
                        Simpan Barang
                    </button>

                    <a href="index.php" class="btn btn-kembali">
                        Kembali
                    </a>
                </div>

            </form>

        </div>

    </div>

</body>
</html>
