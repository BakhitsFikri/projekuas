<?php
// config/auth.php - sesi login + hak akses per role
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// BASE_URL dihitung otomatis dari lokasi folder proyek (contoh: /projekuas/)
if (!defined('BASE_URL')) {
    $folderProyek = str_replace('\\', '/', realpath(__DIR__ . '/..'));
    $docRoot      = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
    $base = '/';
    if ($docRoot !== '' && stripos($folderProyek, $docRoot) === 0) {
        $base = substr($folderProyek, strlen($docRoot)) . '/';
    }
    define('BASE_URL', $base);
}

/*
 * idrole => halaman yang boleh dibuka.
 * Nama halaman = nama folder di pages/ ; 'dashboard' = index.php di root.
 */
$AKSES = [
    1 => ['dashboard', 'satuan', 'vendor', 'role', 'barang', 'user', 'margin_penjualan', 'penjualan', 'pengadaan', 'penerimaan'], // Administrator (super admin)
    2 => ['dashboard', 'satuan', 'vendor', 'barang', 'penerimaan'],                                           // Staff Gudang
    3 => ['dashboard', 'penjualan'],                                                                   // Kasir
    4 => ['dashboard', 'vendor', 'barang', 'pengadaan'],                                               // Staff Pembelian (manager)
    5 => ['dashboard', 'satuan', 'vendor', 'role', 'barang', 'user', 'margin_penjualan', 'penjualan', 'pengadaan', 'penerimaan'], // Supervisor (lihat saja)
];

$BACA_SAJA = [5]; // role yang hanya boleh melihat data

function sudahLogin() {
    return isset($_SESSION['iduser']);
}

function wajibLogin() {
    if (!sudahLogin()) {
        header('Location: ' . BASE_URL . 'login.php');
        exit;
    }
}

function bolehAkses($halaman) {
    global $AKSES;
    $idrole = $_SESSION['idrole'] ?? 0;
    return isset($AKSES[$idrole]) && in_array($halaman, $AKSES[$idrole], true);
}

function halamanAwal() {
    return BASE_URL . 'index.php';
}

// Taruh di paling atas tiap halaman: cekAkses('barang');
function cekAkses($halaman) {
    wajibLogin();
    if (!bolehAkses($halaman)) {
        http_response_code(403);
        echo '<h3>Akses ditolak</h3><p>Role Anda tidak memiliki izin membuka halaman ini.</p>';
        echo '<a href="' . halamanAwal() . '">Kembali</a>';
        exit;
    }
}

function baca_saja() {
    global $BACA_SAJA;
    return in_array($_SESSION['idrole'] ?? 0, $BACA_SAJA, true);
}