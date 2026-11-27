<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
requireLogin();

$pdo = getDB();
$user = currentUser();
$isAdminUser = isAdmin();

if ($isAdminUser) {
    $totalUsers = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user'")->fetchColumn();
    $totalMotor = (int) $pdo->query('SELECT COUNT(*) FROM kendaraan')->fetchColumn();
    $totalKonsul = (int) $pdo->query('SELECT COUNT(*) FROM konsultasi')->fetchColumn();
    $totalMasterKerusakan = (int) $pdo->query('SELECT COUNT(*) FROM kerusakan')->fetchColumn();

    $recentKonsul = $pdo->query(
        'SELECT k.*, u.nama_lengkap, m.merk, m.tipe_motor, m.no_polisi, kr.nama_kerusakan, kr.tingkat_urgensi
         FROM konsultasi k
         JOIN users u ON k.user_id = u.id
         JOIN kendaraan m ON k.kendaraan_id = m.id
         LEFT JOIN kerusakan kr ON k.kerusakan_utama_id = kr.id
         ORDER BY k.tanggal_konsultasi DESC
         LIMIT 8'
    )->fetchAll();

    $motorList = $pdo->query(
        'SELECT m.*, u.nama_lengkap
         FROM kendaraan m
         JOIN users u ON m.user_id = u.id
         ORDER BY m.created_at DESC LIMIT 6'
    )->fetchAll();
} else {
    $stmtCountMotor = $pdo->prepare('SELECT COUNT(*) FROM kendaraan WHERE user_id = ?');
    $stmtCountMotor->execute([$user['id']]);
    $totalMotor = (int) $stmtCountMotor->fetchColumn();

    $stmtCountKonsul = $pdo->prepare('SELECT COUNT(*) FROM konsultasi WHERE user_id = ?');
    $stmtCountKonsul->execute([$user['id']]);
    $totalKonsul = (int) $stmtCountKonsul->fetchColumn();

    $stmtLatest = $pdo->prepare(
        'SELECT k.*, m.merk, m.tipe_motor, m.no_polisi, kr.nama_kerusakan, kr.tingkat_urgensi
         FROM konsultasi k
         JOIN kendaraan m ON k.kendaraan_id = m.id
         LEFT JOIN kerusakan kr ON k.kerusakan_utama_id = kr.id
         WHERE k.user_id = ?
         ORDER BY k.tanggal_konsultasi DESC
         LIMIT 5'
    );
    $stmtLatest->execute([$user['id']]);
    $recentKonsul = $stmtLatest->fetchAll();

    $stmtMotor = $pdo->prepare('SELECT * FROM kendaraan WHERE user_id = ? ORDER BY created_at DESC');
    $stmtMotor->execute([$user['id']]);
    $motorList = $stmtMotor->fetchAll();
}

$pageTitle = 'Dashboard';
$pageSubtitle = $isAdminUser
    ? 'Ringkasan Aktivitas Bengkel & Konsultasi Masuk'
    : 'Ringkasan Kendaraan & Riwayat Konsultasi Anda';

require_once __DIR__ . '/includes/header.php';
?>

<div class="stats-grid">
    <?php if ($isAdminUser): ?>
        <a href="admin_users.php" class="stat-card" style="text-decoration:none; color:inherit; display:block;">
            <div class="stat-label">Pemilik Motor Terdaftar</div>
            <div class="stat-value"><?= $totalUsers ?></div>
            <div class="stat-hint">Akun pengguna aktif &rarr;</div>
        </a>
        <a href="kendaraan.php" class="stat-card" style="text-decoration:none; color:inherit; display:block;">
            <div class="stat-label">Total Kendaraan</div>
            <div class="stat-value"><?= $totalMotor ?></div>
            <div class="stat-hint">Unit motor tersimpan &rarr;</div>
        </a>
        <a href="riwayat.php" class="stat-card" style="text-decoration:none; color:inherit; display:block;">
            <div class="stat-label">Total Konsultasi</div>
            <div class="stat-value"><?= $totalKonsul ?></div>
            <div class="stat-hint">Diagnosa kerusakan &amp; servis &rarr;</div>
        </a>
        <a href="konsultasi_input.php" class="stat-card" style="text-decoration:none; color:inherit; display:block;">
            <div class="stat-label">Basis Pengetahuan</div>
            <div class="stat-value"><?= $totalMasterKerusakan ?></div>
            <div class="stat-hint">Jenis kerusakan terdaftar &rarr;</div>
        </a>
    <?php else: ?>
        <a href="kendaraan.php" class="stat-card" style="text-decoration:none; color:inherit; display:block;">
            <div class="stat-label">Motor Saya</div>
            <div class="stat-value"><?= $totalMotor ?></div>
            <div class="stat-hint">Unit kendaraan terdaftar &rarr;</div>
        </a>
        <a href="riwayat.php" class="stat-card" style="text-decoration:none; color:inherit; display:block;">
            <div class="stat-label">Total Konsultasi</div>
            <div class="stat-value"><?= $totalKonsul ?></div>
            <div class="stat-hint">Riwayat diagnosa tersimpan &rarr;</div>
        </a>
        <a href="riwayat.php" class="stat-card" style="text-decoration:none; color:inherit; display:block;">
            <div class="stat-label">Diagnosa Terakhir</div>
            <div class="stat-value" style="font-size:1.1rem; line-height:1.35;">
                <?= !empty($recentKonsul[0]['nama_kerusakan']) ? e($recentKonsul[0]['nama_kerusakan']) : 'Belum Ada' ?>
            </div>
            <div class="stat-hint">
                <?= !empty($recentKonsul[0]) ? e(formatTanggal($recentKonsul[0]['tanggal_konsultasi'])) : 'Mulai konsultasi pertama Anda' ?> &rarr;
            </div>
        </a>
    <?php endif; ?>
</div>

<div class="card">
    <div class="card-header">
        <div>
            <h3 class="card-title">Aksi Cepat Sistem</h3>
            <div style="font-size:0.86rem; color:var(--muted);">Alur penggunaan: Input Data Motor &rarr; Input Gejala &amp; Kilometer &rarr; Lihat Output Diagnosa &amp; Rekomendasi Perawatan.</div>
        </div>
        <div style="display:flex; gap:10px; flex-wrap:wrap;">
            <a href="kendaraan.php" class="btn btn-outline">+ Tambah / Kelola Motor</a>
            <a href="konsultasi_input.php" class="btn btn-primary">Mulai Input Konsultasi</a>
            <a href="notifikasi.php" class="btn btn-outline">🔔 Notifikasi Perawatan</a>
            <a href="profil.php" class="btn btn-outline">👤 Profil Saya</a>
            <?php if ($isAdminUser): ?>
                <a href="admin_users.php" class="btn btn-outline">👥 Kelola Pengguna</a>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-header">
            <h3 class="card-title"><?= $isAdminUser ? 'Data Kendaraan Terbaru' : 'Daftar Motor Saya' ?></h3>
            <a href="kendaraan.php" class="btn btn-outline btn-sm">Kelola Motor</a>
        </div>
        <?php if (empty($motorList)): ?>
            <div class="empty-state">
                Belum ada data motor. <a href="kendaraan.php">Tambahkan motor terlebih dahulu</a>.
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Motor</th>
                            <th>Transmisi</th>
                            <th>No. Polisi</th>
                            <th>KM Terakhir</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($motorList as $m): ?>
                            <tr>
                                <td>
                                    <strong><?= e($m['merk'] . ' ' . $m['tipe_motor']) ?></strong>
                                    <div style="font-size:0.8rem; color:var(--muted);">
                                        Tahun <?= (int) $m['tahun_pembuatan'] ?>
                                        <?= $isAdminUser && isset($m['nama_lengkap']) ? ' &bull; ' . e($m['nama_lengkap']) : '' ?>
                                    </div>
                                </td>
                                <td><span class="badge badge-neutral"><?= e($m['jenis_transmisi']) ?></span></td>
                                <td><code><?= e($m['no_polisi']) ?></code></td>
                                <td><?= number_format((int) $m['kilometer_terakhir'], 0, ',', '.') ?> km</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Konsultasi Terbaru</h3>
            <a href="riwayat.php" class="btn btn-outline btn-sm">Lihat Semua</a>
        </div>
        <?php if (empty($recentKonsul)): ?>
            <div class="empty-state">
                Belum ada riwayat konsultasi. <a href="konsultasi_input.php">Input konsultasi sekarang</a>.
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Kode &amp; Motor</th>
                            <th>Hasil Utama</th>
                            <th>Status</th>
                            <th>Output</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentKonsul as $row): ?>
                            <tr>
                                <td>
                                    <strong><?= e($row['kode_konsultasi']) ?></strong>
                                    <div style="font-size:0.8rem; color:var(--muted);">
                                        <?= e($row['merk'] . ' ' . $row['tipe_motor']) ?>
                                        <?= $isAdminUser && isset($row['nama_lengkap']) ? ' (' . e($row['nama_lengkap']) . ')' : '' ?>
                                    </div>
                                </td>
                                <td>
                                    <?php if ($row['nama_kerusakan']): ?>
                                        <div style="font-weight:600; font-size:0.86rem;"><?= e($row['nama_kerusakan']) ?></div>
                                        <small style="color:var(--muted);">Kecocokan <?= number_format((float) $row['persentase_kecocokan'], 1) ?>%</small>
                                    <?php else: ?>
                                        <span style="color:var(--muted);">Perlu Review Mekanik</span>
                                    <?php endif; ?>
                                </td>
                                <td><span class="badge <?= statusPenangananBadge($row['status_penanganan']) ?>"><?= e($row['status_penanganan']) ?></span></td>
                                <td><a href="konsultasi_hasil.php?id=<?= (int) $row['id'] ?>" class="btn btn-primary btn-sm">Lihat Output</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
