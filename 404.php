<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

http_response_code(404);

$pageTitle    = 'Halaman Tidak Ditemukan';
$pageSubtitle = 'Error 404 — Halaman yang Anda cari tidak tersedia';
require_once __DIR__ . '/includes/header.php';
?>

<div class="card" style="text-align:center;padding:48px 24px;">
    <div style="font-size:4rem;margin-bottom:16px;">🔧</div>
    <h1 style="color:var(--primary);font-size:3rem;margin:0 0 8px;">404</h1>
    <h2 style="margin:0 0 12px;font-size:1.3rem;">Halaman Tidak Ditemukan</h2>
    <p style="color:var(--muted);max-width:420px;margin:0 auto 24px;">
        Halaman yang Anda cari tidak tersedia atau telah dipindahkan.
        Gunakan menu navigasi atau kembali ke beranda.
    </p>
    <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;">
        <a href="index.php" class="btn btn-primary">Ke Beranda</a>
        <a href="dashboard.php" class="btn btn-outline">Dashboard</a>
        <a href="konsultasi_input.php" class="btn btn-outline">Konsultasi Baru</a>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
