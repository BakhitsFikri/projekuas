<?php
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/database.php';

wajibLogin();
cekAkses('penjualan');

if (baca_saja()) {
    die("Anda hanya memiliki akses baca.");
}

// Mengambil barang aktif beserta stok terakhir dan harga jual
$stmt = $pdo->query("
    SELECT
        b.idbarang,
        b.nama,
        b.harga,
        ROUND(
            b.harga * (1 + COALESCE(m.person, 0) / 100)
        ) AS harga_jual,
        COALESCE(fn_stok_barang(b.idbarang), 0) AS stok
    FROM barang b
    LEFT JOIN (
        SELECT person
        FROM margin_penjualan
        WHERE status = 1
        ORDER BY created_at DESC, idmaargin_penjualan DESC
        LIMIT 1
    ) m ON 1=1
    WHERE b.status = 1
    ORDER BY b.nama
");

$barang = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pesan = '';
$berhasil = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $idbarang = $_POST['idbarang'] ?? [];
    $jumlah = $_POST['jumlah'] ?? [];
    $iduser = (int) ($_SESSION['iduser'] ?? 0);

    if ($iduser <= 0) {
        $pesan = "ID user tidak ditemukan.";

    } elseif (!is_array($idbarang) || !is_array($jumlah)) {
        $pesan = "Data barang tidak valid.";

    } elseif (count($idbarang) == 0) {
        $pesan = "Tambahkan minimal satu barang.";

    } else {

        $daftarBarang = [];
        $barangDuplikat = [];
        $valid = true;

        // Validasi seluruh barang
        foreach ($idbarang as $i => $id) {

            $id = (int) $id;
            $qty = (int) ($jumlah[$i] ?? 0);

            if ($id <= 0 || $qty <= 0) {
                $valid = false;
                $pesan = "Barang dan jumlah harus diisi dengan benar.";
                break;
            }

            // Mencegah barang yang sama dimasukkan berulang
            if (isset($barangDuplikat[$id])) {
                $valid = false;
                $pesan = "Barang yang sama tidak boleh dipilih dua kali.";
                break;
            }

            $barangDuplikat[$id] = true;

            $daftarBarang[] = [
                'idbarang' => $id,
                'jumlah' => $qty
            ];
        }

        if ($valid) {
            try {

                $pdo->beginTransaction();

                $idpenjualan = null;

                // Memproses semua barang ke satu nota
                foreach ($daftarBarang as $item) {

                    $stmt = $pdo->prepare("
                        CALL sp_tambah_penjualan(?, ?, ?, ?)
                    ");

                    $stmt->execute([
                        $idpenjualan,
                        $iduser,
                        $item['idbarang'],
                        $item['jumlah']
                    ]);

                    $hasil = null;

                    // Membaca hasil Stored Procedure
                    do {
                        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

                        if (!empty($rows)) {
                            $hasil = $rows[0];
                        }

                    } while ($stmt->nextRowset());

                    $stmt->closeCursor();

                    // Jika SP mengembalikan pesan error
                    if (isset($hasil['pesan'])) {
                        throw new Exception($hasil['pesan']);
                    }

                    // Mengambil ID nota dari transaksi pertama
                    if (isset($hasil['idpenjualan'])) {
                        $idpenjualan = (int) $hasil['idpenjualan'];
                    }

                    if (!$idpenjualan) {
                        throw new Exception(
                            "SP tidak mengembalikan ID penjualan."
                        );
                    }
                }

                // Jika semua barang berhasil
                $pdo->commit();

                $berhasil = true;
                $pesan = "Penjualan berhasil disimpan dalam satu nota. ID Penjualan: " . $idpenjualan;

            } catch (Exception $e) {

                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                $pesan = "Penjualan gagal: " . $e->getMessage();
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Penjualan</title>

    <style>
        
* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
    font-family: Arial, sans-serif;
}

body {
    background: #f3f6f5;
    padding: 30px 20px;
    color: #333;
    min-height: 100vh;
}

.container {
    max-width: 1250px;
    margin: auto;
    background: #fff;
    padding: 40px;
    border-radius: 16px;
    box-shadow: 0 4px 18px rgba(0,0,0,0.06);
}

.header {
    margin-bottom: 28px;
}

.header h1 {
    color: #1d604d;
    font-size: 30px;
    margin-bottom: 14px;
}

.header p {
    font-size: 18px;
    color: #666;
}

h3 {
    font-size: 21px;
    margin-bottom: 25px;
    color: #1d604d;
}

.barang-row {
    display: flex;
    gap: 20px;
    align-items: end;
    margin-bottom: 15px;
    padding: 20px;
    background: #f4f8f6;
    border-radius: 12px;
}

.field {
    flex: 1;
    min-width: 0;
}

label {
    display: block;
    margin-bottom: 10px;
    font-weight: bold;
    font-size: 17px;
}

select, input {
    width: 100%;
    padding: 14px 15px;
    border: 1px solid #d1ded8;
    border-radius: 9px;
    background: white;
    font-size: 16px;
    outline: none;
}

select:focus, input:focus {
    border-color: #1d604d;
    box-shadow: 0 0 0 3px rgba(29,96,77,0.12);
}

button {
    padding: 13px 22px;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    font-size: 15px;
    transition: 0.2s;
}

.btn-tambah {
    background: #e0eee8;
    color: #1d604d;
    margin-top: 5px;
}

.btn-tambah:hover {
    background: #c9e1d5;
}

.btn-hapus {
    background: #fee2e2;
    color: #b91c1c;
    white-space: nowrap;
}

.btn-hapus:hover {
    background: #fecaca;
}

.btn-simpan {
    background: #1d604d;
    color: white;
    margin-top: 25px;
    padding: 15px 25px;
    font-size: 16px;
}

.btn-simpan:hover {
    background: #164b3c;
}

.pesan {
    margin: 20px 0;
    padding: 15px;
    background: #e0eee8;
    border-radius: 8px;
    color: #1d604d;
    font-size: 15px;
}

.pesan.error {
    background: #fee2e2;
    color: #b91c1c;
}

.ringkasan {
    margin-top: 32px;
    padding: 26px;
    background: #f4f8f6;
    border-radius: 12px;
}

.ringkasan h3 {
    margin-bottom: 22px;
}

.ringkasan p {
    display: flex;
    justify-content: space-between;
    margin-bottom: 20px;
    font-size: 18px;
}

.ringkasan strong {
    font-weight: bold;
}

.ringkasan .total {
    border-top: 1px solid #d5e2dc;
    padding-top: 20px;
    margin-bottom: 0;
    font-size: 20px;
    color: #1d604d;
}

.kembali {
    margin-top: 22px;
}

.kembali a {
    color: #1d604d;
    font-size: 18px;
    text-decoration: none;
}

.kembali a:hover {
    text-decoration: underline;
}

@media (max-width: 700px) {
    body {
        padding: 15px 10px;
    }

    .container {
        padding: 22px 18px;
    }

    .header h1 {
        font-size: 25px;
    }

    .barang-row {
        flex-direction: column;
        align-items: stretch;
        gap: 15px;
    }

    .barang-row button {
        width: 100%;
    }

    .ringkasan {
        padding: 20px;
    }

    .aksi {
        flex-direction: column;
    }
}

    </style>
</head>

<body>

<div class="container">

    <div class="header">
        <h1>Tambah Penjualan</h1>
        <p>Halaman Kasir</p>
    </div>

    <?php if ($pesan): ?>
        <div class="pesan <?= !$berhasil ? 'error' : '' ?>">
            <?= htmlspecialchars($pesan) ?>
        </div>
    <?php endif; ?>

    <form method="POST" id="formPenjualan">

        <h3>Daftar Barang</h3>

        <div id="daftarBarang">

            <div class="barang-row">

                <div class="field">
                    <label>Barang</label>

                    <select name="idbarang[]" class="barang" required>
                        <option value="">-- Pilih Barang --</option>

                        <?php foreach ($barang as $b): ?>
                            <option
                                value="<?= (int) $b['idbarang'] ?>"
                                data-harga="<?= (int) $b['harga_jual'] ?>"
                                data-stok="<?= (int) $b['stok'] ?>"
                            >
                                <?= htmlspecialchars($b['nama']) ?>
                                - Rp<?= number_format($b['harga_jual'], 0, ',', '.') ?>
                                - Stok <?= (int) $b['stok'] ?>
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="field">
                    <label>Jumlah</label>

                    <input
                        type="number"
                        name="jumlah[]"
                        class="jumlah"
                        min="1"
                        required
                        placeholder="Jumlah"
                    >
                </div>

                <button
                    type="button"
                    class="btn-hapus"
                    onclick="hapusBarang(this)"
                >
                    Hapus
                </button>

            </div>

        </div>

        <button
            type="button"
            class="btn-tambah"
            onclick="tambahBarang()"
        >
            + Tambah Barang
        </button>

        <div class="ringkasan">

            <h3>Ringkasan Penjualan</h3>

            <p>
                <span>Subtotal</span>
                <strong id="subtotal">Rp0</strong>
            </p>

            <p>
                <span>PPN (11%)</span>
                <strong id="ppn">Rp0</strong>
            </p>

            <p class="total">
                <span>Total Bayar</span>
                <strong id="total">Rp0</strong>
            </p>

        </div>

        <button type="submit" class="btn-simpan">
            Simpan Penjualan
        </button>

    </form>

    <div class="kembali">
        <a href="index.php">Kembali ke Data Penjualan</a>
    </div>

</div>

<script>

// Menambahkan baris barang
function tambahBarang() {

    const daftar = document.getElementById('daftarBarang');
    const barisPertama = daftar.querySelector('.barang-row');
    const barisBaru = barisPertama.cloneNode(true);

    barisBaru.querySelector('select').value = '';
    barisBaru.querySelector('input').value = '';

    daftar.appendChild(barisBaru);

    hitungTotal();
}

// Menghapus baris barang
function hapusBarang(button) {

    const daftar = document.getElementById('daftarBarang');
    const baris = button.closest('.barang-row');

    if (daftar.querySelectorAll('.barang-row').length > 1) {
        baris.remove();
    }

    hitungTotal();
}

// Format rupiah
function rupiah(angka) {
    return 'Rp' + Number(angka).toLocaleString('id-ID');
}

// Menghitung subtotal, PPN, dan total
function hitungTotal() {

    let subtotal = 0;

    document.querySelectorAll('.barang-row').forEach(function(row) {

        const select = row.querySelector('.barang');
        const jumlah = row.querySelector('.jumlah');
        const option = select.options[select.selectedIndex];

        if (option && option.dataset.harga) {

            const harga = Number(option.dataset.harga);
            const qty = Number(jumlah.value) || 0;

            subtotal += harga * qty;
        }
    });

    const ppn = Math.round(subtotal * 0.11);
    const total = subtotal + ppn;

    document.getElementById('subtotal').textContent = rupiah(subtotal);
    document.getElementById('ppn').textContent = rupiah(ppn);
    document.getElementById('total').textContent = rupiah(total);
}

// Menghitung otomatis saat barang atau jumlah berubah
document.addEventListener('input', hitungTotal);
document.addEventListener('change', hitungTotal);

// Perhitungan awal
hitungTotal();

</script>

</body>
</html>
