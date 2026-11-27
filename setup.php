<?php
/**
 * Installer / Setup Otomatis Database MySQL dari file database.sql
 */
require_once __DIR__ . '/config/database.php';

$status = null;
$detail = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' || isset($_GET['run'])) {
    try {
        $dsn = sprintf('mysql:host=%s;port=%s;charset=utf8mb4', DB_HOST, DB_PORT);
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);

        $sqlPath = __DIR__ . '/database.sql';
        if (!file_exists($sqlPath)) {
            throw new RuntimeException('File database.sql tidak ditemukan.');
        }

        $sql = file_get_contents($sqlPath);
        // Bersihkan komentar baris "-- ..." agar pemisahan query bersih
        $lines = explode("\n", $sql);
        $cleanLines = array_filter($lines, fn($line) => !str_starts_with(ltrim($line), '--'));
        $cleanSql = implode("\n", $cleanLines);

        $statements = array_filter(array_map('trim', explode(';', $cleanSql)));
        foreach ($statements as $stmt) {
            if ($stmt !== '') {
                $pdo->exec($stmt);
            }
        }

        $status = 'success';
        $detail = 'Database <strong>' . htmlspecialchars(DB_NAME) . '</strong> beserta seluruh tabel dan data awal berhasil diinstal!';
    } catch (Throwable $e) {
        $status = 'error';
        $detail = htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup Database - <?= htmlspecialchars(APP_NAME) ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth-body">
    <div class="auth-wrapper" style="max-width:560px;">
        <div class="auth-card">
            <div class="brand-badge">Setup MySQL Otomatis</div>
            <h1 class="auth-title"><?= htmlspecialchars(APP_NAME) ?></h1>
            <p class="auth-subtitle">Inisialisasi database <code><?= htmlspecialchars(DB_NAME) ?></code>, tabel relasional, akun demo, master gejala, kerusakan, aturan, dan paket perawatan motor.</p>

            <?php if ($status === 'success'): ?>
                <div class="alert alert-success"><?= $detail ?></div>
                <div class="demo-box" style="margin-top:16px;">
                    <strong>Akun Demo Siap Digunakan:</strong>
                    <ul>
                        <li>Admin / Mekanik: <code>admin</code> / <code>admin123</code></li>
                        <li>Pengguna Motor: <code>budi</code> / <code>user123</code></li>
                    </ul>
                </div>
                <a href="login.php" class="btn btn-primary btn-block" style="margin-top:18px; text-align:center;">Lanjut ke Halaman Login</a>
            <?php elseif ($status === 'error'): ?>
                <div class="alert alert-error"><strong>Gagal Setup:</strong> <?= $detail ?></div>
                <p style="font-size:0.9rem; color:var(--muted);">Pastikan service <strong>MySQL</strong> di XAMPP Control Panel sudah berstatus <em>Running</em>.</p>
                <form method="post" style="margin-top:16px;">
                    <button type="submit" class="btn btn-primary btn-block">Coba Lagi Setup Database</button>
                </form>
            <?php else: ?>
                <form method="post">
                    <div class="demo-box" style="margin-bottom:16px;">
                        <strong>Konfigurasi Koneksi (config/database.php):</strong>
                        <ul>
                            <li>Host: <code><?= htmlspecialchars(DB_HOST) ?>:<?= htmlspecialchars(DB_PORT) ?></code></li>
                            <li>Database: <code><?= htmlspecialchars(DB_NAME) ?></code></li>
                            <li>User: <code><?= htmlspecialchars(DB_USER) ?></code></li>
                        </ul>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block">Buat Database &amp; Isi Data Awal</button>
                    <a href="login.php" class="btn btn-outline btn-block" style="margin-top:10px; text-align:center;">Kembali ke Login</a>
                </form>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
