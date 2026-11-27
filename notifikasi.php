<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
requireLogin();

$pdo  = getDB();
$user = currentUser();

// Ambil semua konsultasi milik user (admin lihat semua) + item perawatan "Segera"
if (isAdmin()) {
    $stmtNotif = $pdo->query(
        'SELECT kp.status_kebutuhan, kp.alasan_rekomendasi,
                pp.nama_perawatan, pp.estimasi_biaya,
                k.kode_konsultasi, k.tanggal_konsultasi, k.id AS konsultasi_id,
                m.merk, m.tipe_motor, m.no_polisi, m.jenis_transmisi,
                u.nama_lengkap
         FROM konsultasi_perawatan kp
         JOIN konsultasi k ON kp.konsultasi_id = k.id
         JOIN paket_perawatan pp ON kp.paket_perawatan_id = pp.id
         JOIN kendaraan m ON k.kendaraan_id = m.id
         JOIN users u ON k.user_id = u.id
         WHERE kp.status_kebutuhan IN ("Segera Ganti / Servis", "Jadwal Dekat")
         ORDER BY FIELD(kp.status_kebutuhan,"Segera Ganti / Servis","Jadwal Dekat"),
                  k.tanggal_konsultasi DESC
         LIMIT 60'
    );
} else {
    $stmtNotif = $pdo->prepare(
        'SELECT kp.status_kebutuhan, kp.alasan_rekomendasi,
                pp.nama_perawatan, pp.estimasi_biaya,
                k.kode_konsultasi, k.tanggal_konsultasi, k.id AS konsultasi_id,
                m.merk, m.tipe_motor, m.no_polisi, m.jenis_transmisi
         FROM konsultasi_perawatan kp
         JOIN konsultasi k ON kp.konsultasi_id = k.id
         JOIN paket_perawatan pp ON kp.paket_perawatan_id = pp.id
         JOIN kendaraan m ON k.kendaraan_id = m.id
         WHERE k.user_id = ?
           AND kp.status_kebutuhan IN ("Segera Ganti / Servis", "Jadwal Dekat")
         ORDER BY FIELD(kp.status_kebutuhan,"Segera Ganti / Servis","Jadwal Dekat"),
                  k.tanggal_konsultasi DESC
         LIMIT 40'
    );
    $stmtNotif->execute([$user['id']]);
}
$notifList  = $stmtNotif->fetchAll();

$jumlahSegera  = 0;
$jumlahDekat   = 0;
$totalSegera   = 0;
foreach ($notifList as $n) {
    if ($n['status_kebutuhan'] === 'Segera Ganti / Servis') {
        $jumlahSegera++;
        $totalSegera += (int)$n['estimasi_biaya'];
    } else {
        $jumlahDekat++;
    }
}

$pageTitle    = 'Notifikasi Perawatan';
$pageSubtitle = 'Peringatan jadwal servis & perawatan berdasarkan hasil konsultasi';
require_once __DIR__ . '/includes/header.php';
?>

<!-- Summary badges -->
<div class="stats-grid" style="grid-template-columns:repeat(3,minmax(0,1fr));margin-bottom:22px;">
    <div class="stat-card" style="border-left:4px solid var(--danger);">
        <div class="stat-label">Segera Diservis</div>
        <div class="stat-value" style="color:var(--danger);"><?= $jumlahSegera ?></div>
        <div class="stat-hint">Item perawatan mendesak</div>
    </div>
    <div class="stat-card" style="border-left:4px solid var(--warning);">
        <div class="stat-label">Jadwal Dekat</div>
        <div class="stat-value" style="color:var(--warning);"><?= $jumlahDekat ?></div>
        <div class="stat-hint">Perlu diperhatikan segera</div>
    </div>
    <div class="stat-card" style="border-left:4px solid var(--primary);">
        <div class="stat-label">Estimasi Biaya Prioritas</div>
        <div class="stat-value" style="font-size:1.2rem;"><?= formatRupiah($totalSegera) ?></div>
        <div class="stat-hint">Total item "Segera Diservis"</div>
    </div>
</div>

<?php if (empty($notifList)): ?>
    <div class="card">
        <div class="empty-state">
            <div style="font-size:2.5rem;margin-bottom:12px;">✅</div>
            <h3 style="color:var(--success);margin:0 0 8px;">Semua Perawatan Motor Terpantau!</h3>
            <p>Tidak ada item perawatan yang mendesak saat ini. Lakukan konsultasi berkala agar jadwal servis selalu terpantau.</p>
            <a href="konsultasi_input.php" class="btn btn-primary" style="margin-top:14px;">+ Konsultasi Baru</a>
        </div>
    </div>
<?php else: ?>
    <?php
    $groupedByStatus = [];
    foreach ($notifList as $n) {
        $groupedByStatus[$n['status_kebutuhan']][] = $n;
    }
    ?>
    <?php foreach ($groupedByStatus as $statusLabel => $items): ?>
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <span class="badge <?= kebutuhanBadgeClass($statusLabel) ?>" style="font-size:0.85rem;padding:5px 14px;margin-right:8px;">
                        <?= e($statusLabel) ?>
                    </span>
                    <?= count($items) ?> Item Perawatan
                </h3>
                <?php if ($statusLabel === 'Segera Ganti / Servis'): ?>
                    <a href="konsultasi_input.php" class="btn btn-primary btn-sm">Konsultasi Sekarang</a>
                <?php endif; ?>
            </div>

            <div style="display:grid;gap:12px;">
                <?php foreach ($items as $n): ?>
                    <div style="display:flex;align-items:flex-start;gap:14px;padding:14px;border:1.5px solid <?= $n['status_kebutuhan'] === 'Segera Ganti / Servis' ? '#fca5a5' : '#fcd34d' ?>;border-radius:14px;background:<?= $n['status_kebutuhan'] === 'Segera Ganti / Servis' ? '#fff5f5' : '#fffbeb' ?>;">
                        <div style="width:42px;height:42px;border-radius:50%;background:<?= $n['status_kebutuhan'] === 'Segera Ganti / Servis' ? 'var(--danger)' : 'var(--warning)' ?>;color:#fff;display:flex;align-items:center;justify-content:center;font-size:1.2rem;flex-shrink:0;">
                            <?= $n['status_kebutuhan'] === 'Segera Ganti / Servis' ? '⚠' : '🔔' ?>
                        </div>
                        <div style="flex:1;min-width:0;">
                            <div style="font-weight:800;font-size:0.95rem;color:var(--text);">
                                <?= e($n['nama_perawatan']) ?>
                            </div>
                            <div style="font-size:0.83rem;color:var(--muted);margin:3px 0 6px;">
                                <?= e($n['merk'] . ' ' . $n['tipe_motor']) ?>
                                (<?= e($n['jenis_transmisi']) ?>) &bull;
                                <code><?= e($n['no_polisi']) ?></code>
                                <?php if (isAdmin() && isset($n['nama_lengkap'])): ?>
                                    &bull; Pemilik: <strong><?= e($n['nama_lengkap']) ?></strong>
                                <?php endif; ?>
                            </div>
                            <div style="font-size:0.83rem;color:#4b3536;"><?= e($n['alasan_rekomendasi']) ?></div>
                            <div style="margin-top:8px;font-size:0.8rem;color:var(--muted);">
                                Kode Konsultasi: <code><?= e($n['kode_konsultasi']) ?></code> &bull;
                                <?= e(formatTanggal($n['tanggal_konsultasi'])) ?> &bull;
                                Est. Biaya: <strong><?= formatRupiah((int)$n['estimasi_biaya']) ?></strong>
                            </div>
                        </div>
                        <div style="flex-shrink:0;">
                            <a href="konsultasi_hasil.php?id=<?= (int)$n['konsultasi_id'] ?>"
                               class="btn btn-outline btn-sm">Lihat Detail</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<div class="card" style="text-align:center;padding:20px 24px;">
    <p style="margin:0 0 14px;color:var(--muted);font-size:0.9rem;">
        Notifikasi dihitung otomatis dari riwayat konsultasi terakhir berdasarkan odometer &amp; jadwal servis motor Anda.
    </p>
    <div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap;">
        <a href="konsultasi_input.php" class="btn btn-primary">+ Konsultasi &amp; Cek Jadwal Baru</a>
        <a href="riwayat.php" class="btn btn-outline">Lihat Semua Riwayat</a>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
