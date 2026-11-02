<?php
// login.php (di root proyek)
require_once __DIR__ . '/config/database.php'; // menyediakan $pdo
require_once __DIR__ . '/config/auth.php';

if (sudahLogin()) {
    header('Location: ' . halamanAwal());
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $inputUsername = trim($_POST['username'] ?? '');
    $inputPassword = $_POST['password'] ?? '';

    // Mendukung password teks biasa maupun hasil SHA2 (sesuai isi tabel user)
    $stmt = $pdo->prepare(
        "SELECT u.iduser, u.username, u.idrole, r.nama_role
         FROM `user` u
         JOIN `role` r ON r.idrole = u.idrole
         WHERE u.username = ?
           AND (u.`PASSWORD` = ? OR u.`PASSWORD` = SHA2(?, 256))"
    );
    $stmt->execute([$inputUsername, $inputPassword, $inputPassword]);
    $akun = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($akun) {
        session_regenerate_id(true);
        $_SESSION['iduser']    = $akun['iduser'];
        $_SESSION['username']  = $akun['username'];
        $_SESSION['idrole']    = (int) $akun['idrole'];
        $_SESSION['nama_role'] = $akun['nama_role'];

        header('Location: ' . halamanAwal());
        exit;
    }
    $error = 'Username atau password salah.';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk - Pengelolaan Barang</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center;
            font-family: Arial, Helvetica, sans-serif; background: #eef3f1;
        }
        .kartu {
            width: 100%; max-width: 380px; background: #fff; padding: 32px 28px;
            border-radius: 10px; box-shadow: 0 4px 18px rgba(0,0,0,.08);
        }
        h2 { margin: 0 0 4px; color: #1f5f4a; }
        p.sub { margin: 0 0 22px; color: #667; font-size: 14px; }
        label { display: block; margin-bottom: 6px; font-size: 14px; color: #334; }
        input {
            width: 100%; padding: 10px 12px; margin-bottom: 16px; font-size: 15px;
            border: 1px solid #c9d3cf; border-radius: 6px;
        }
        input:focus { outline: none; border-color: #1f5f4a; }
        button {
            width: 100%; padding: 11px; font-size: 15px; color: #fff; background: #1f5f4a;
            border: 0; border-radius: 6px; cursor: pointer;
        }
        button:hover { background: #17493a; }
        .error {
            margin-bottom: 16px; padding: 10px 12px; font-size: 14px;
            color: #8a1c1c; background: #fdecec; border-radius: 6px;
        }
    </style>
</head>
<body>
    <div class="kartu">
        <h2>Pengelolaan Barang</h2>
        <p class="sub">Silakan masuk untuk melanjutkan</p>

        <?php if ($error): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="post">
            <label for="username">Username</label>
            <input type="text" id="username" name="username" required autofocus>

            <label for="password">Password</label>
            <input type="password" id="password" name="password" required>

            <button type="submit">Masuk</button>
        </form>
    </div>
</body>
</html>