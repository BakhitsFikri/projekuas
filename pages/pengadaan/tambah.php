<?php
require_once __DIR__ . '/../../config/auth.php';
cekAkses('pengadaan');

// Role yang hanya boleh melihat (Supervisor) tidak boleh membuat pengadaan
if (baca_saja()) {
    http_response_code(403);
    die('Akses ditolak: role Anda hanya dapat melihat data.');
}

require_once __DIR__ . '/../../config/database.php';

$daftarVendor = $pdo->query("SELECT idvendor, nama_vendor FROM vendor WHERE status = '1' ORDER BY nama_vendor")
                    ->fetchAll(PDO::FETCH_ASSOC);
$daftarBarang = $pdo->query("SELECT idbarang, nama, harga FROM barang WHERE STATUS = 1 ORDER BY nama")
                    ->fetchAll(PDO::FETCH_ASSOC);

$error = '';
$idvendor = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idvendor     = (int) ($_POST['idvendor'] ?? 0);
    $listBarang   = $_POST['idbarang'] ?? [];
    $listJumlah   = $_POST['jumlah'] ?? [];
    $listHarga    = $_POST['harga'] ?? [];

    $items = [];
    foreach ($listBarang as $i => $idb) {
        $idb = (int) $idb;
        $jml = (int) ($listJumlah[$i] ?? 0);
        $hrg = (int) ($listHarga[$i] ?? 0);

        if ($idb <= 0 && $jml <= 0 && $hrg <= 0) {
            continue; // baris kosong dilewati
        }
        if ($idb <= 0 || $jml <= 0 || $hrg <= 0) {
            $error = 'Setiap baris harus berisi barang, jumlah, dan harga yang lebih dari 0.';
            break;
        }
        $items[] = ['idbarang' => $idb, 'jumlah' => $jml, 'harga' => $hrg];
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

            $idpengadaan = (int) $pdo->query("SELECT COALESCE(MAX(idpengadaan), 0) + 1 FROM pengadaan")->fetchColumn();
            $iddetail    = (int) $pdo->query("SELECT COALESCE(MAX(iddetail_pengadaan), 0) FROM detail_pengadaan")->fetchColumn();

            $subtotal = 0;
            foreach ($items as $it) {
                $subtotal += $it['jumlah'] * $it['harga'];
            }
            $ppn   = (int) round($subtotal * 0.11);
            $total = $subtotal + $ppn;

            // STATUS 'P' = diproses (belum diterima)
            $stmt = $pdo->prepare(
                "INSERT INTO pengadaan
                    (idpengadaan, `timestamp`, user_iduser, STATUS, vendor_idvendor, subtotal_nilai, ppn, total_nilai)
                 VALUES (?, NOW(), ?, 'P', ?, ?, ?, ?)"
            );
            $stmt->execute([$idpengadaan, $_SESSION['iduser'], $idvendor, $subtotal, $ppn, $total]);

            $stmtDetail = $pdo->prepare(
                "INSERT INTO detail_pengadaan
                    (iddetail_pengadaan, harga_satuan, jumlah, subtotal, idbarang, idpengadaan)
                 VALUES (?, ?, ?, ?, ?, ?)"
            );
            foreach ($items as $it) {
                $iddetail++;
                $stmtDetail->execute([
                    $iddetail, $it['harga'], $it['jumlah'],
                    $it['harga'] * $it['jumlah'], $it['idbarang'], $idpengadaan
                ]);
            }

            $pdo->commit();
            $_SESSION['pesan'] = 'Pengadaan #' . $idpengadaan . ' berhasil disimpan.';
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

// Opsi barang untuk dropdown (dipakai juga oleh template baris)
$opsiBarang = '<option value="">-- Pilih barang --</option>';
foreach ($daftarBarang as $b) {
    $opsiBarang .= '<option value="' . (int) $b['idbarang'] . '" data-harga="' . (int) $b['harga'] . '">'
                 . htmlspecialchars($b['nama']) . '</option>';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Buat Pengadaan - Sistem Informasi</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/tema.css">
</head>
<body>

    <header class="atas">
        <span><a href="index.php">&larr; Daftar Pengadaan</a></span>
        <span>
            <?= htmlspecialchars($_SESSION['username']) ?>
            (<?= htmlspecialchars($_SESSION['nama_role']) ?>)
            &nbsp;|&nbsp; <a href="<?= BASE_URL ?>logout.php">Keluar</a>
        </span>
    </header>

    <main>
        <div class="judul">
            <div>
                <h1>Buat Pengadaan Barang</h1>
                <p>Pilih vendor, lalu isi barang yang akan dipesan.</p>
            </div>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="post">
            <div class="kartu isi">
                <div class="form-baris">
                    <label for="idvendor">Vendor</label>
                    <select name="idvendor" id="idvendor" required>
                        <option value="">-- Pilih vendor --</option>
                        <?php foreach ($daftarVendor as $v): ?>
                            <option value="<?= (int) $v['idvendor'] ?>" <?= $idvendor == $v['idvendor'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($v['nama_vendor']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="kartu">
                <table>
                    <thead>
                        <tr>
                            <th>Barang</th>
                            <th>Jumlah</th>
                            <th>Harga Satuan (Rp)</th>
                            <th class="angka">Subtotal</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody id="isiBaris"></tbody>
                </table>
            </div>

            <button type="button" class="btn btn-garis" onclick="tambahBaris()">+ Tambah Baris</button>

            <div class="ringkasan">
                <div><span>Subtotal</span><span id="txtSubtotal">Rp 0</span></div>
                <div><span>PPN 11%</span><span id="txtPpn">Rp 0</span></div>
                <div class="total"><span>Total</span><span id="txtTotal">Rp 0</span></div>
            </div>

            <p style="margin-top:22px;">
                <button type="submit" class="btn btn-utama">Simpan Pengadaan</button>
                <a href="index.php" class="btn btn-batal">Batal</a>
            </p>
        </form>
    </main>

    <template id="barisTemplate">
        <tr>
            <td>
                <select name="idbarang[]" onchange="isiHarga(this)">
                    <?= $opsiBarang ?>
                </select>
            </td>
            <td><input type="number" name="jumlah[]" class="jumlah" min="1" oninput="hitung()"></td>
            <td><input type="number" name="harga[]" class="harga" min="1" oninput="hitung()"></td>
            <td class="angka subtotal">Rp 0</td>
            <td><button type="button" class="btn btn-hapus" onclick="hapusBaris(this)">Hapus</button></td>
        </tr>
    </template>

    <script>
        function rupiah(n) {
            return 'Rp ' + n.toLocaleString('id-ID');
        }

        function tambahBaris() {
            var tpl = document.getElementById('barisTemplate');
            document.getElementById('isiBaris').appendChild(tpl.content.cloneNode(true));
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
            }
            hitung();
        }

        function hitung() {
            var subtotal = 0;
            document.querySelectorAll('#isiBaris tr').forEach(function (tr) {
                var jml = parseInt(tr.querySelector('.jumlah').value) || 0;
                var hrg = parseInt(tr.querySelector('.harga').value) || 0;
                tr.querySelector('.subtotal').textContent = rupiah(jml * hrg);
                subtotal += jml * hrg;
            });
            var ppn = Math.round(subtotal * 0.11);
            document.getElementById('txtSubtotal').textContent = rupiah(subtotal);
            document.getElementById('txtPpn').textContent = rupiah(ppn);
            document.getElementById('txtTotal').textContent = rupiah(subtotal + ppn);
        }

        tambahBaris();
    </script>

</body>
</html>