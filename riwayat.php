<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
requireLogin();

$pdo = getDB();
$user = currentUser();
$isAdminUser = isAdmin();

// Hapus riwayat konsultasi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    verifyCsrf();
    $delId = (int) ($_POST['id'] ?? 0);
    if ($isAdminUser) {
        $stmtDel = $pdo->prepare('DELETE FROM konsultasi WHERE id = ?');
        $stmtDel->execute([$delId]);
    } else {
        $stmtDel = $pdo->prepare('DELETE FROM konsultasi WHERE id = ? AND user_id = ?');
        $stmtDel->execute([$delId, $user['id']]);
    }
    setFlash('success', 'Riwayat konsultasi berhasil dihapus.');
    header('Location: riwayat.php');
    exit;
}

$q = trim($_GET['q'] ?? '');
$statusFilter = $_GET['status'] ?? '';

$sql = '
    SELECT k.*, u.nama_lengkap, m.merk, m.tipe_motor, m.jenis_transmisi, m.no_polisi,
           kr.nama_kerusakan, kr.tingkat_urgensi
    FROM konsultasi k
    JOIN users u ON k.user_id = u.id
    JOIN kendaraan m ON k.kendaraan_id = m.id
    LEFT JOIN kerusakan kr ON k.kerusakan_utama_id = kr.id
    WHERE 1=1
';
$params = [];

if (!$isAdminUser) {
    $sql .= ' AND k.user_id = ?';
    $params[] = $user['id'];
}

if ($q !== '') {
    $sql .= ' AND (k.kode_konsultasi LIKE ? OR m.merk LIKE ? OR m.tipe_motor LIKE ? OR m.no_polisi LIKE ? OR kr.nama_kerusakan LIKE ? OR u.nama_lengkap LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like, $like, $like);
}

if (in_array($statusFilter, ['Menunggu Review', 'Selesai Diagnosa', 'Sudah Diservis'], true)) {
    $sql .= ' AND k.status_penanganan = ?';
    $params[] = $statusFilter;
}

$sql .= ' ORDER BY k.tanggal_konsultasi DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$riwayat = $stmt->fetchAll();

$pageTitle = 'Output & Riwayat Konsultasi';
$pageSubtitle = $isAdminUser ? 'Seluruh data konsultasi pengguna beserta hasil diagnosa' : 'Daftar hasil diagnosa dan rekomendasi perawatan motor Anda';
require_once __DIR__ . '/includes/header.php';
?>

<div class="card">
    <form method="get" style="display:flex; gap:12px; flex-wrap:wrap; align-items:flex-end;">
        <div style="flex:1; min-width:220px;">
            <label for="q">Cari Kode / Motor / Plat / Kerusakan</label>
            <input type="text" id="q" name="q" value="<?= e($q) ?>" placeholder="Contoh: KNS-, Vario, B 4512, Aki...">
        </div>
        <div style="min-width:190px;">
            <label for="status">Filter Status</label>
            <select id="status" name="status">
                <option value="">Semua Status</option>
                <?php foreach (['Menunggu Review', 'Selesai Diagnosa', 'Sudah Diservis'] as $st): ?>
                    <option value="<?= $st ?>" <?= $statusFilter === $st ? 'selected' : '' ?>><?= $st ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div style="display:flex; gap:8px;">
            <button type="submit" class="btn btn-secondary">Filter</button>
            <a href="riwayat.php" class="btn btn-outline">Reset</a>
        </div>
    </form>
</div>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Daftar Output Konsultasi (<?= count($riwayat) ?>)</h3>
        <a href="konsultasi_input.php" class="btn btn-primary btn-sm">+ Input Konsultasi Baru</a>
    </div>

    <?php if (empty($riwayat)): ?>
        <div class="empty-state">
            Belum ada data konsultasi yang sesuai. <a href="konsultasi_input.php">Mulai konsultasi baru sekarang</a>.
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Kode &amp; Tanggal</th>
                        <th>Kendaraan</th>
                        <th>KM &amp; Servis</th>
                        <th>Diagnosa Utama</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($riwayat as $row): ?>
                        <tr>
                            <td>
                                <strong><?= e($row['kode_konsultasi']) ?></strong>
                                <div style="font-size:0.8rem; color:var(--muted);"><?= e(formatTanggal($row['tanggal_konsultasi'])) ?></div>
                                <?php if ($isAdminUser): ?>
                                    <div style="font-size:0.78rem; color:var(--muted);">Oleh: <?= e($row['nama_lengkap']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong><?= e($row['merk'] . ' ' . $row['tipe_motor']) ?></strong>
                                <div style="font-size:0.8rem; color:var(--muted);">
                                    <?= e($row['jenis_transmisi']) ?> &bull; <code><?= e($row['no_polisi']) ?></code>
                                </div>
                            </td>
                            <td>
                                <?= number_format((int) $row['kilometer_saat_ini'], 0, ',', '.') ?> km
                                <div style="font-size:0.8rem; color:var(--muted);"><?= (int) $row['bulan_sejak_servis'] ?> bln lalu</div>
                            </td>
                            <td>
                                <?php if ($row['nama_kerusakan']): ?>
                                    <strong><?= e($row['nama_kerusakan']) ?></strong>
                                    <div style="margin-top:4px; display:flex; gap:6px; align-items:center;">
                                        <span class="badge <?= urgencyBadgeClass($row['tingkat_urgensi']) ?>"><?= e($row['tingkat_urgensi']) ?></span>
                                        <small style="color:var(--muted);"><?= number_format((float) $row['persentase_kecocokan'], 1) ?>%</small>
                                    </div>
                                <?php else: ?>
                                    <span style="color:var(--muted);">Menunggu review mekanik</span>
                                <?php endif; ?>
                            </td>
                            <td><span class="badge <?= statusPenangananBadge($row['status_penanganan']) ?>"><?= e($row['status_penanganan']) ?></span></td>
                            <td>
                                <div style="display:flex; gap:6px; flex-wrap:wrap;">
                                    <a href="konsultasi_hasil.php?id=<?= (int) $row['id'] ?>" class="btn btn-primary btn-sm">Lihat Output</a>
                                    <a href="cetak_laporan.php?id=<?= (int) $row['id'] ?>" class="btn btn-outline btn-sm" target="_blank">🖨️ Cetak</a>
                                    <form method="post" onsubmit="return confirm('Hapus riwayat konsultasi ini?');" style="display:inline;">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                        <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
