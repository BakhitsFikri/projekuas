
<?php

require_once __DIR__ . '/../../config/database.php';

$id = $_GET['id'] ?? '';

if (!ctype_digit((string) $id)) {
    die('ID barang tidak valid.');
}

try {
    $stmt = $pdo->prepare(
        "DELETE FROM barang WHERE idbarang = :id"
    );

    $stmt->execute([':id' => $id]);

    header('Location: index.php');
    exit;

} catch (PDOException $e) {
    die(
        'Barang tidak dapat dihapus. Barang mungkin sudah digunakan dalam transaksi.'
    );
}
