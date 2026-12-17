<?php
require_once __DIR__ . '/../../config/auth.php';
cekAkses('pengadaan');

if (baca_saja()) {
    http_response_code(403);
    die('Akses ditolak: role Anda hanya dapat melihat data.');
}

require_once __DIR__ . '/../../config/database.php';

$daftarVendor = $pdo->query("
    SELECT idvendor, nama_vendor
    FROM vendor
    WHERE status = '1'
    ORDER BY nama_vendor
")->fetchAll(PDO::FETCH_ASSOC);

$daftarBarang = $pdo->query("
    SELECT idbarang, nama, harga
    FROM barang
    WHERE STATUS = 1
    ORDER BY nama
")->fetchAll(PDO::FETCH_ASSOC);

$error = '';
$idvendor = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $idvendor   = (int) ($_POST['idvendor'] ?? 0);
    $listBarang = $_POST['idbarang'] ?? [];
    $listJumlah = $_POST['jumlah'] ?? [];
    $listHarga  = $_POST['harga'] ?? [];

    $items = [];

    foreach ($listBarang as $i => $idb) {

        $idb = (int) $idb;
        $jml = (int) ($listJumlah[$i] ?? 0);
        $hrg = (int) ($listHarga[$i] ?? 0);

        if ($idb <= 0 && $jml <= 0 && $hrg <= 0) {
            continue;
        }

        if ($idb <= 0 || $jml <= 0 || $hrg <= 0) {
            $error = 'Setiap baris harus berisi barang, jumlah, dan harga yang lebih dari 0.';
            break;
        }

        $items[] = [
            'idbarang' => $idb,
            'jumlah'   => $jml,
            'harga'    => $hrg
        ];
    }

    if ($error === '' && $idvendor <= 0) {
        $error = 'Pilih vendor terlebih dahulu.';
    }

    if ($error === '' && count($items) === 0) {
        $error = 'Tambahkan minimal satu barang.';
    }

    if ($error === '') {
        try {
            $pdo->beginTransaction();

            $idpengadaan = (int) $pdo->query("
                SELECT COALESCE(MAX(idpengadaan), 0) + 1
                FROM pengadaan
            ")->fetchColumn();

            $iddetail = (int) $pdo->query("
                SELECT COALESCE(MAX(iddetail_pengadaan), 0)
                FROM detail_pengadaan
            ")->fetchColumn();

            $subtotal = 0;

            foreach ($items as $it) {
                $subtotal += $it['jumlah'] * $it['harga'];
            }

            $ppn   = (int) round($subtotal * 0.11);
            $total = $subtotal + $ppn;

            $stmt = $pdo->prepare("
                INSERT INTO pengadaan
                (
                    idpengadaan,
                    `timestamp`,
                    user_iduser,
                    STATUS,
                    vendor_idvendor,
                    subtotal_nilai,
                    ppn,
                    total_nilai
                )
                VALUES (?, NOW(), ?, 'P', ?, ?, ?, ?)
            ");

            $stmt->execute([
                $idpengadaan,
                $_SESSION['iduser'],
                $idvendor,
                $subtotal,
                $ppn,
                $total
            ]);

            $stmtDetail = $pdo->prepare("
                INSERT INTO detail_pengadaan
                (
                    iddetail_pengadaan,
                    harga_satuan,
                    jumlah,
                    subtotal,
                    idbarang,
                    idpengadaan
                )
                VALUES (?, ?, ?, ?, ?, ?)
            ");

            foreach ($items as $it) {

                $iddetail++;

                $stmtDetail->execute([
                    $iddetail,
                    $it['harga'],
                    $it['jumlah'],
                    $it['harga'] * $it['jumlah'],
                    $it['idbarang'],
                    $idpengadaan
                ]);
            }

            $pdo->commit();

            $_SESSION['pesan'] =
                'Pengadaan #' . $idpengadaan . ' berhasil disimpan.';

            header('Location: index.php');
            exit;

        } catch (Exception $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $error = 'Gagal menyimpan pengadaan: ' . $e->getMessage();
        }
    }
}

// Membuat opsi barang untuk dropdown
$opsiBarang = '<option value="">-- Pilih barang --</option>';

foreach ($daftarBarang as $b) {
    $opsiBarang .=
        '<option value="' . (int) $b['idbarang'] .
        '" data-harga="' . (int) $b['harga'] . '">' .
        htmlspecialchars($b['nama']) .
        '</option>';
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Buat Pengadaan Barang</title>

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
            flex-wrap: wrap;
            gap: 12px;
        }

        .navbar h2 {
            font-size: 21px;
        }

        .navbar .akun {
            font-size: 14px;
        }

        .navbar a {
            color: white;
            text-decoration: none;
        }

        .navbar a:hover {
            text-decoration: underline;
        }

        .container {
            max-width: 1100px;
            margin: 40px auto;
            padding: 0 20px;
        }

        .judul {
            margin-bottom: 25px;
        }

        .judul h1 {
            color: #1d604d;
            font-size: 27px;
            margin-bottom: 8px;
        }

        .judul p {
            color: #777;
            font-size: 14px;
        }

        .card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 20px;
            box-shadow: 0 4px 18px rgba(0,0,0,0.05);
        }

        .card h3 {
            color: #1d604d;
            font-size: 17px;
            margin-bottom: 20px;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            font-size: 14px;
            font-weight: bold;
            margin-bottom: 9px;
        }

        .form-group select,
        .form-group input {
            width: 100%;
            padding: 12px;
            border: 1px solid #d6dedb;
            border-radius: 7px;
            background: white;
            font-size: 14px;
            outline: none;
        }

        .form-group select:focus,
        .form-group input:focus,
        table input:focus,
        table select:focus {
            border-color: #1d604d;
            box-shadow: 0 0 0 3px rgba(29,96,77,0.1);
        }

        .alert {
            padding: 14px 16px;
            border-radius: 7px;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .alert-error {
            background: #fdeaea;
            color: #b42318;
        }

        .table-wrapper {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 650px;
        }

        table th {
            background: #edf4f0;
            color: #1d604d;
            padding: 15px 12px;
            text-align: left;
            font-size: 14px;
        }

        table td {
            padding: 12px;
            border-bottom: 1px solid #eee;
            vertical-align: middle;
        }

        table input,
        table select {
            width: 100%;
            min-width: 100px;
            padding: 11px;
            border: 1px solid #d6dedb;
            border-radius: 6px;
            font-size: 14px;
            outline: none;
        }

        .angka {
            text-align: right;
            white-space: nowrap;
        }

        .subtotal {
            font-weight: bold;
            color: #1d604d;
        }

        .btn {
            display: inline-block;
            border: none;
            border-radius: 7px;
            padding: 12px 20px;
            font-size: 14px;
            font-weight: bold;
            text-decoration: none;
            cursor: pointer;
            transition: 0.2s;
        }

        .btn-utama {
            background: #1d604d;
            color: white;
        }

        .btn-utama:hover {
            background: #164b3c;
        }

        .btn-garis {
            background: white;
            color: #1d604d;
            border: 1px solid #1d604d;
        }

        .btn-garis:hover {
            background: #edf4f0;
        }

        .btn-hapus {
            background: #fdeaea;
            color: #b42318;
            padding: 9px 13px;
        }

        .btn-hapus:hover {
            background: #fbd5d5;
        }

        .btn-batal {
            background: #e9efec;
            color: #1d604d;
        }

        .btn-batal:hover {
            background: #dce6e1;
        }

        .ringkasan {
            max-width: 380px;
            margin-left: auto;
            background: white;
            padding: 22px;
            border-radius: 10px;
            box-shadow: 0 4px 18px rgba(0,0,0,0.05);
        }

        .ringkasan div {
            display: flex;
            justify-content: space-between;
            margin-bottom: 13px;
            font-size: 14px;
        }

        .ringkasan .total {
            border-top: 1px solid #ddd;
            padding-top: 15px;
            margin-top: 15px;
            margin-bottom: 0;
            font-size: 18px;
            font-weight: bold;
            color: #1d604d;
        }

        .aksi {
            display: flex;
            gap: 12px;
            margin-top: 25px;
        }

        @media (max-width: 600px) {
            .navbar {
                padding: 18px 20px;
            }

            .container {
                margin: 25px auto;
            }

            .card {
                padding: 18px;
            }

            .aksi {
                flex-direction: column;
            }

            .aksi .btn {
                text-align: center;
            }

            .ringkasan {
                max-width: 100%;
            }
        }
    </style>
</head>

<body>

    <header class="navbar">
        <h2>PROJEK UAS</h2>

        <div class="akun">
            <?= htmlspecialchars($_SESSION['username']) ?>
            (<?= htmlspecialchars($_SESSION['nama_role']) ?>)
            &nbsp; | &nbsp;
            <a href="<?= BASE_URL ?>logout.php">Keluar</a>
        </div>
    </header>

    <main class="container">

        <div class="judul">
            <h1>Buat Pengadaan Barang</h1>
            <p>Pilih vendor, lalu isi barang yang akan dipesan.</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <!-- PILIH VENDOR -->
            <div class="card">
                <h3>Informasi Pengadaan</h3>

                <div class="form-group">
                    <label for="idvendor">Vendor</label>

                    <select name="idvendor" id="idvendor" required>
                        <option value="">-- Pilih Vendor --</option>

                        <?php foreach ($daftarVendor as $v): ?>
                            <option
                                value="<?= (int) $v['idvendor'] ?>"
                                <?= $idvendor == $v['idvendor'] ? 'selected' : '' ?>
                            >
                                <?= htmlspecialchars($v['nama_vendor']) ?>
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>
            </div>

            <!-- DAFTAR BARANG -->
            <div class="card">
                <h3>Daftar Barang Pengadaan</h3>

                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>Barang</th>
                                <th>Jumlah</th>
                                <th>Harga Satuan (Rp)</th>
                                <th class="angka">Subtotal</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>

                        <tbody id="isiBaris"></tbody>
                    </table>
                </div>

                <button
                    type="button"
                    class="btn btn-garis"
                    onclick="tambahBaris()"
                    style="margin-top: 18px;"
                >
                    + Tambah Baris
                </button>
            </div>

            <!-- RINGKASAN -->
            <div class="ringkasan">
                <div>
                    <span>Subtotal</span>
                    <span id="txtSubtotal">Rp 0</span>
                </div>

                <div>
                    <span>PPN 11%</span>
                    <span id="txtPpn">Rp 0</span>
                </div>

                <div class="total">
                    <span>Total</span>
                    <span id="txtTotal">Rp 0</span>
                </div>
            </div>

            <!-- TOMBOL -->
            <div class="aksi">
                <button type="submit" class="btn btn-utama">
                    Simpan Pengadaan
                </button>

                <a href="index.php" class="btn btn-batal">
                    Batal
                </a>
            </div>

        </form>

    </main>

    <!-- TEMPLATE BARIS BARANG -->
    <template id="barisTemplate">
        <tr>
            <td>
                <select name="idbarang[]" onchange="isiHarga(this)">
                    <?= $opsiBarang ?>
                </select>
            </td>

            <td>
                <input
                    type="number"
                    name="jumlah[]"
                    class="jumlah"
                    min="1"
                    placeholder="Jumlah"
                    oninput="hitung()"
                >
            </td>

            <td>
                <input
                    type="number"
                    name="harga[]"
                    class="harga"
                    min="1"
                    placeholder="Harga satuan"
                    oninput="hitung()"
                >
            </td>

            <td class="angka subtotal">
                Rp 0
            </td>

            <td>
                <button
                    type="button"
                    class="btn btn-hapus"
                    onclick="hapusBaris(this)"
                >
                    Hapus
                </button>
            </td>
        </tr>
    </template>

    <script>
        function rupiah(n) {
            return 'Rp ' + n.toLocaleString('id-ID');
        }

        function tambahBaris() {
            var tpl = document.getElementById('barisTemplate');

            document.getElementById('isiBaris')
                .appendChild(tpl.content.cloneNode(true));

            hitung();
        }

        function hapusBaris(tombol) {
            var semua = document.querySelectorAll('#isiBaris tr');

            if (semua.length > 1) {
                tombol.closest('tr').remove();
                hitung();
            }
        }

        function isiHarga(pilihan) {
            var opt = pilihan.options[pilihan.selectedIndex];
            var baris = pilihan.closest('tr');

            if (opt.dataset.harga) {
                baris.querySelector('.harga').value = opt.dataset.harga;
            } else {
                baris.querySelector('.harga').value = '';
            }

            hitung();
        }

        function hitung() {
            var subtotal = 0;

            document.querySelectorAll('#isiBaris tr')
                .forEach(function (tr) {

                    var jml = parseInt(
                        tr.querySelector('.jumlah').value
                    ) || 0;

                    var hrg = parseInt(
                        tr.querySelector('.harga').value
                    ) || 0;

                    var totalBaris = jml * hrg;

                    tr.querySelector('.subtotal').textContent =
                        rupiah(totalBaris);

                    subtotal += totalBaris;
                });

            var ppn = Math.round(subtotal * 0.11);
            var total = subtotal + ppn;

            document.getElementById('txtSubtotal').textContent =
                rupiah(subtotal);

            document.getElementById('txtPpn').textContent =
                rupiah(ppn);

            document.getElementById('txtTotal').textContent =
                rupiah(total);
        }

        // Otomatis menampilkan satu baris saat halaman dibuka
        tambahBaris();
    </script>

</body>
</html>
