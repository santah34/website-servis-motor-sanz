<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$usernameInput = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $usernameInput = trim($_POST['username'] ?? '');
    $password      = $_POST['password'] ?? '';

    if ($usernameInput === '' || $password === '') {
        $error = 'Username/email dan password wajib diisi.';
    } else {
        $pdo = getDB();
        $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ? OR email = ? LIMIT 1');
        $stmt->execute([$usernameInput, $usernameInput]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            loginUser($user);
            setFlash('success', 'Selamat datang kembali, ' . $user['nama_lengkap'] . '!');
            header('Location: dashboard.php');
            exit;
        }
        $error = 'Username/email atau password salah.';
    }
}

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth-body">
<div class="auth-wrapper">
    <div class="auth-grid">
        <section class="auth-hero">
            <div>
                <span class="brand-badge">Sistem Informasi Berbasis Web &amp; MySQL</span>
                <div style="margin:16px 0 14px; display:flex; align-items:center; gap:14px;">
                    <div style="width:72px;height:72px;border-radius:50%;overflow:hidden;border:3px solid rgba(255,255,255,0.4);flex-shrink:0;box-shadow:0 6px 18px rgba(0,0,0,0.25);">
                        <img src="assets/img/profil-mekanik.jpg" alt="Mekanik Sanz Mecanic" style="width:100%;height:100%;object-fit:cover;object-position:center top;">
                    </div>
                    <div>
                        <div style="font-weight:800;font-size:1rem;color:#fff;">Sanz Mecanic</div>
                        <div style="font-size:0.8rem;color:#fde8e9;">Ahli Perawatan Motor Matic, Bebek &amp; Sport</div>
                    </div>
                </div>
                <h1>Rancang Bangun Sistem Informasi Konsultasi Kerusakan &amp; Rekomendasi Perawatan Motor</h1>
                <p>Platform diagnosa keluhan sepeda motor berbasis aturan gejala (Forward Chaining) sekaligus penjadwalan perawatan berkala otomatis sesuai kilometer dan tipe transmisi.</p>
                <ul class="auth-features">
                    <li>Input data motor (Matic, Bebek, Sport) &amp; jarak tempuh (KM)</li>
                    <li>Input checklist gejala kerusakan mesin, kelistrikan, CVT &amp; rem</li>
                    <li>Output hasil diagnosa dengan skor kecocokan, solusi &amp; estimasi biaya</li>
                    <li>Output rekomendasi perawatan berkala &amp; cetak laporan bengkel</li>
                </ul>
            </div>
            <div style="font-size:0.82rem; color:#fde8e9; margin-top:24px;">
                &copy; <?= date('Y') ?> <?= e(APP_NAME) ?> &bull; PHP 8 + MySQL
            </div>
        </section>

        <section class="auth-card">
            <span class="brand-badge">Masuk Akun</span>
            <h2 class="auth-title">Login ke Sistem</h2>
            <p class="auth-subtitle">Silakan masuk menggunakan username atau email terdaftar.</p>

            <?php if ($flash): ?>
                <div class="alert <?= $flash['type'] === 'success' ? 'alert-success' : 'alert-error' ?>">
                    <?= e($flash['message']) ?>
                </div>
            <?php endif; ?>

            <?php if ($error !== ''): ?>
                <div class="alert alert-error"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="post" autocomplete="on">
                <?= csrfField() ?>
                <div class="form-group">
                    <label for="username">Username atau Email</label>
                    <input type="text" id="username" name="username" value="<?= e($usernameInput) ?>" placeholder="Contoh: budi atau admin" required autofocus>
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" placeholder="Masukkan password" required>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Masuk Sekarang</button>
            </form>

            <p style="margin-top:16px; font-size:0.9rem; text-align:center;">
                Belum punya akun? <a href="register.php"><strong>Daftar Akun Baru</strong></a> &bull; <a href="index.php">Kembali ke Beranda</a>
            </p>

            <div class="demo-box">
                <strong>Akun Demo Bawaan:</strong>
                <ul>
                    <li><strong>Pengguna Motor:</strong> <code>budi</code> / <code>user123</code></li>
                    <li><strong>Admin / Mekanik:</strong> <code>admin</code> / <code>admin123</code></li>
                </ul>
                <div style="margin-top:8px;">
                    <a href="setup.php" style="font-size:0.82rem;">Belum impor MySQL? Jalankan Setup Database</a>
                </div>
            </div>
        </section>
    </div>
</div>
</body>
</html>
