<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

$errors = [];
$old = [
    'nama_lengkap' => '',
    'username'     => '',
    'email'        => '',
    'no_hp'        => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $old['nama_lengkap'] = trim($_POST['nama_lengkap'] ?? '');
    $old['username']     = trim($_POST['username'] ?? '');
    $old['email']        = trim($_POST['email'] ?? '');
    $old['no_hp']        = trim($_POST['no_hp'] ?? '');
    $password            = $_POST['password'] ?? '';
    $konfirmasi          = $_POST['konfirmasi_password'] ?? '';

    if ($old['nama_lengkap'] === '') {
        $errors[] = 'Nama lengkap wajib diisi.';
    }
    if (!preg_match('/^[a-zA-Z0-9_]{3,30}$/', $old['username'])) {
        $errors[] = 'Username harus 3-30 karakter (huruf, angka, atau garis bawah).';
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Format email tidak valid.';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Password minimal 6 karakter.';
    }
    if ($password !== $konfirmasi) {
        $errors[] = 'Konfirmasi password tidak cocok.';
    }

    if (empty($errors)) {
        $pdo = getDB();
        $stmtCheck = $pdo->prepare('SELECT id FROM users WHERE username = ? OR email = ? LIMIT 1');
        $stmtCheck->execute([$old['username'], $old['email']]);
        if ($stmtCheck->fetch()) {
            $errors[] = 'Username atau email sudah terdaftar.';
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $stmtIns = $pdo->prepare(
                'INSERT INTO users (nama_lengkap, username, email, no_hp, password_hash, role) VALUES (?, ?, ?, ?, ?, ?)'
            );
            $stmtIns->execute([
                $old['nama_lengkap'],
                $old['username'],
                $old['email'],
                $old['no_hp'] !== '' ? $old['no_hp'] : null,
                $hash,
                'user',
            ]);
            setFlash('success', 'Registrasi berhasil! Silakan login dengan akun baru Anda.');
            header('Location: login.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun - <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth-body">
<div class="auth-wrapper" style="max-width:540px;">
    <div class="auth-card">
        <span class="brand-badge">Registrasi Pemilik Motor</span>
        <h1 class="auth-title">Buat Akun Baru</h1>
        <p class="auth-subtitle">Daftarkan akun untuk menyimpan data motor dan riwayat konsultasi kerusakan.</p>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <ul style="margin:0; padding-left:18px;">
                    <?php foreach ($errors as $err): ?>
                        <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post">
            <?= csrfField() ?>
            <div class="form-group">
                <label for="nama_lengkap">Nama Lengkap</label>
                <input type="text" id="nama_lengkap" name="nama_lengkap" value="<?= e($old['nama_lengkap']) ?>" placeholder="Nama lengkap Anda" required>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" value="<?= e($old['username']) ?>" placeholder="Contoh: andi_motor" required>
                </div>
                <div class="form-group">
                    <label for="no_hp">No. HP / WhatsApp</label>
                    <input type="text" id="no_hp" name="no_hp" value="<?= e($old['no_hp']) ?>" placeholder="08xxxxxxxxxx">
                </div>
            </div>
            <div class="form-group">
                <label for="email">Alamat Email</label>
                <input type="email" id="email" name="email" value="<?= e($old['email']) ?>" placeholder="nama@email.com" required>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="password">Password (min. 6 karakter)</label>
                    <input type="password" id="password" name="password" required>
                </div>
                <div class="form-group">
                    <label for="konfirmasi_password">Ulangi Password</label>
                    <input type="password" id="konfirmasi_password" name="konfirmasi_password" required>
                </div>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Daftar Sekarang</button>
        </form>

        <p style="margin-top:16px; font-size:0.9rem; text-align:center;">
            Sudah memiliki akun? <a href="login.php"><strong>Kembali ke Login</strong></a> &bull; <a href="index.php">Beranda</a>
        </p>
    </div>
</div>
</body>
</html>
