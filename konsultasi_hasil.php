<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
requireLogin();

$pdo = getDB();
$user = currentUser();
$isAdminUser = isAdmin();
$id = (int) ($_GET['id'] ?? 0);

if ($id <= 0) {
    setFlash('error', 'ID konsultasi tidak valid.');
    header('Location: riwayat.php');
    exit;
}

// Admin dapat memperbarui status penanganan dan catatan mekanik
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $isAdminUser) {
    verifyCsrf();
    $statusBaru = $_POST['status_penanganan'] ?? 'Selesai Diagnosa';
    $catatanMekanik = trim($_POST['catatan_mekanik'] ?? '');
    if (!in_array($statusBaru, ['Menunggu Review', 'Selesai Diagnosa', 'Sudah Diservis'], true)) {
        $statusBaru = 'Selesai Diagnosa';
    }
    $stmtUpd = $pdo->prepare('UPDATE konsultasi SET status_penanganan = ?, catatan_mekanik = ? WHERE id = ?');
    $stmtUpd->execute([$statusBaru, $catatanMekanik !== '' ? $catatanMekanik : null, $id]);
    setFlash('success', 'Status penanganan dan catatan mekanik berhasil diperbarui.');
    header('Location: konsultasi_hasil.php?id=' . $id);
    exit;
}

// Ambil header konsultasi
$sqlHeader = '
    SELECT k.*,
           u.nama_lengkap, u.no_hp, u.email,
           m.merk, m.tipe_motor, m.jenis_transmisi, m.tahun_pembuatan, m.no_polisi,
           kr.kode_kerusakan AS utama_kode, kr.nama_kerusakan AS utama_nama,
           kr.tingkat_urgensi AS utama_urgensi, kr.deskripsi AS utama_deskripsi,
           kr.solusi_perbaikan AS utama_solusi, kr.estimasi_biaya_min AS utama_biaya_min,
           kr.estimasi_biaya_max AS utama_biaya_max
    FROM konsultasi k
    JOIN users u ON k.user_id = u.id
    JOIN kendaraan m ON k.kendaraan_id = m.id
    LEFT JOIN kerusakan kr ON k.kerusakan_utama_id = kr.id
    WHERE k.id = ?
';
if (!$isAdminUser) {
    $sqlHeader .= ' AND k.user_id = ?';
}
$stmtHeader = $pdo->prepare($sqlHeader);
$stmtHeader->execute($isAdminUser ? [$id] : [$id, $user['id']]);
$konsultasi = $stmtHeader->fetch();

if (!$konsultasi) {
    setFlash('error', 'Data konsultasi tidak ditemukan atau Anda tidak memiliki akses.');
    header('Location: riwayat.php');
    exit;
}

// Ambil daftar gejala yang diinput
$stmtGejala = $pdo->prepare(
    'SELECT g.*
     FROM konsultasi_gejala kg
     JOIN gejala g ON kg.gejala_id = g.id
     WHERE kg.konsultasi_id = ?
     ORDER BY g.kode_gejala ASC'
);
$stmtGejala->execute([$id]);
$gejalaDipilih = $stmtGejala->fetchAll();

// Ambil ranking hasil diagnosa
$stmtHasil = $pdo->prepare(
    'SELECT kh.*, kr.kode_kerusakan, kr.nama_kerusakan, kr.tingkat_urgensi,
            kr.solusi_perbaikan, kr.estimasi_biaya_min, kr.estimasi_biaya_max
     FROM konsultasi_hasil kh
     JOIN kerusakan kr ON kh.kerusakan_id = kr.id
     WHERE kh.konsultasi_id = ?
     ORDER BY kh.skor_kecocokan DESC, kh.jumlah_gejala_cocok DESC'
);
$stmtHasil->execute([$id]);
$rankingDiagnosa = $stmtHasil->fetchAll();

// Ambil rekomendasi perawatan motor
$stmtPerawatan = $pdo->prepare(
    'SELECT kp.*, pp.kode_perawatan, pp.nama_perawatan, pp.interval_km,
            pp.interval_bulan, pp.prioritas, pp.estimasi_biaya, pp.keterangan
     FROM konsultasi_perawatan kp
     JOIN paket_perawatan pp ON kp.paket_perawatan_id = pp.id
     WHERE kp.konsultasi_id = ?
     ORDER BY FIELD(kp.status_kebutuhan, "Segera Ganti / Servis", "Jadwal Dekat", "Pantau Berkala"), pp.interval_km ASC'
);
$stmtPerawatan->execute([$id]);
$daftarPerawatan = $stmtPerawatan->fetchAll();

$totalBiayaSegera = 0;
$jumlahSegera = 0;
foreach ($daftarPerawatan as $pr) {
    if ($pr['status_kebutuhan'] === 'Segera Ganti / Servis') {
        $totalBiayaSegera += (int) $pr['estimasi_biaya'];
        $jumlahSegera++;
    }
}

$pageTitle = 'Output Hasil Konsultasi';
$pageSubtitle = 'Laporan Diagnosa Kerusakan & Rekomendasi Perawatan Motor (' . $konsultasi['kode_konsultasi'] . ')';
require_once __DIR__ . '/includes/header.php';
?>

<div class="card no-print" style="padding:14px 20px;">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
        <div>
            <strong>Laporan Konsultasi Siap Dicetak / Disimpan PDF</strong>
            <div style="font-size:0.84rem; color:var(--muted);">Gunakan tombol cetak untuk menyimpan hasil diagnosa &amp; rekomendasi perawatan sebagai PDF atau kertas bengkel.</div>
        </div>
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <a href="riwayat.php" class="btn btn-outline btn-sm">&larr; Riwayat</a>
            <a href="konsultasi_input.php?kendaraan_id=<?= (int) $konsultasi['kendaraan_id'] ?>" class="btn btn-outline btn-sm">Konsultasi Ulang</a>
            <a href="cetak_laporan.php?id=<?= (int) $konsultasi['id'] ?>" class="btn btn-secondary btn-sm" target="_blank">🖨 Cetak Laporan Bengkel</a>
            <button type="button" onclick="window.print()" class="btn btn-outline btn-sm">Print Halaman Ini</button>
        </div>
    </div>
</div>

<!-- OUTPUT 1: DIAGNOSA UTAMA -->
<section class="diagnosis-hero">
    <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:12px;">
        <div>
            <span class="brand-badge">Output Diagnosa Sistem</span>
            <h3>
                <?php if ($konsultasi['utama_nama']): ?>
                    [<?= e($konsultasi['utama_kode']) ?>] <?= e($konsultasi['utama_nama']) ?>
                <?php else: ?>
                    Belum Ditemukan Kecocokan Aturan Pasti
                <?php endif; ?>
            </h3>
            <p style="margin:0; color:#cbd5e1; max-width:760px;">
                <?= $konsultasi['utama_deskripsi']
                    ? e($konsultasi['utama_deskripsi'])
                    : 'Kombinasi gejala yang dipilih belum cocok dengan basis aturan saat ini. Silakan konsultasikan langsung dengan mekanik.' ?>
            </p>
        </div>
        <div style="text-align:right;">
            <?php if ($konsultasi['utama_urgensi']): ?>
                <span class="badge <?= urgencyBadgeClass($konsultasi['utama_urgensi']) ?>">
                    Urgensi: <?= e($konsultasi['utama_urgensi']) ?>
                </span>
            <?php endif; ?>
            <div style="margin-top:10px; font-size:1.75rem; font-weight:900; color:#fde047;">
                <?= number_format((float) $konsultasi['persentase_kecocokan'], 1) ?>%
            </div>
            <div style="font-size:0.78rem; color:#94a3b8;">Tingkat Kecocokan</div>
        </div>
    </div>

    <div class="diagnosis-meta">
        <div>
            <span>Kode Konsultasi</span>
            <strong><?= e($konsultasi['kode_konsultasi']) ?></strong>
        </div>
        <div>
            <span>Tanggal &amp; Status</span>
            <strong><?= e(formatTanggal($konsultasi['tanggal_konsultasi'])) ?></strong> &bull;
            <span class="badge <?= statusPenangananBadge($konsultasi['status_penanganan']) ?>"><?= e($konsultasi['status_penanganan']) ?></span>
        </div>
        <div>
            <span>Kendaraan</span>
            <strong><?= e($konsultasi['merk'] . ' ' . $konsultasi['tipe_motor']) ?> (<?= e($konsultasi['jenis_transmisi']) ?>)</strong>
            &bull; <?= e($konsultasi['no_polisi']) ?>
        </div>
        <div>
            <span>Odometer &amp; Servis</span>
            <strong><?= number_format((int) $konsultasi['kilometer_saat_ini'], 0, ',', '.') ?> km</strong>
            (<?= (int) $konsultasi['bulan_sejak_servis'] ?> bln sejak servis)
        </div>
    </div>
</section>

<div class="grid-2">
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Solusi Perbaikan &amp; Estimasi Biaya</h3>
        </div>
        <?php if ($konsultasi['utama_solusi']): ?>
            <p style="margin-top:0;"><?= nl2br(e($konsultasi['utama_solusi'])) ?></p>
            <div class="alert alert-info" style="margin-bottom:0;">
                <strong>Perkiraan Biaya Perbaikan:</strong><br>
                <?= formatRupiah((int) $konsultasi['utama_biaya_min']) ?> &ndash; <?= formatRupiah((int) $konsultasi['utama_biaya_max']) ?>
                <div style="font-size:0.8rem; margin-top:4px;">*Estimasi dapat berbeda tergantung harga suku cadang asli/aftermarket dan kondisi komponen di bengkel.</div>
            </div>
        <?php else: ?>
            <p style="color:var(--muted);">Belum ada solusi otomatis untuk kombinasi gejala ini.</p>
        <?php endif; ?>

        <?php if (!empty($konsultasi['catatan_mekanik'])): ?>
            <div class="alert alert-success" style="margin-top:14px; margin-bottom:0;">
                <strong>Catatan Mekanik:</strong><br>
                <?= nl2br(e($konsultasi['catatan_mekanik'])) ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Ringkasan Input Gejala (<?= count($gejalaDipilih) ?> Dipilih)</h3>
        </div>
        <ul style="margin:0; padding-left:18px; display:grid; gap:6px;">
            <?php foreach ($gejalaDipilih as $g): ?>
                <li>
                    <span class="symptom-code"><?= e($g['kode_gejala']) ?></span>
                    <strong>[<?= e($g['kategori']) ?>]</strong> <?= e($g['nama_gejala']) ?>
                </li>
            <?php endforeach; ?>
        </ul>
        <?php if (!empty($konsultasi['keluhan_tambahan'])): ?>
            <div style="margin-top:14px; padding:10px 12px; background:var(--surface-2); border-radius:10px; font-size:0.88rem;">
                <strong>Keluhan Tambahan Pemilik:</strong><br>
                <?= nl2br(e($konsultasi['keluhan_tambahan'])) ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- OUTPUT 2: RANKING KEMUNGKINAN KERUSAKAN -->
<div class="card">
    <div class="card-header">
        <h3 class="card-title">Analisis Ranking Kecocokan Kerusakan</h3>
        <span class="badge badge-neutral"><?= count($rankingDiagnosa) ?> Kandidat Kerusakan</span>
    </div>
    <?php if (empty($rankingDiagnosa)): ?>
        <div class="empty-state">Tidak ada aturan kerusakan yang cocok dengan gejala yang dipilih.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Kode &amp; Kerusakan</th>
                        <th>Urgensi</th>
                        <th style="width:200px;">Skor Kecocokan</th>
                        <th>Gejala Cocok</th>
                        <th>Rekomendasi Tindakan</th>
                        <th>Estimasi Biaya</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rankingDiagnosa as $idx => $h): ?>
                        <tr>
                            <td>
                                <strong><?= ($idx === 0 ? '★ ' : '') . e($h['kode_kerusakan'] . ' - ' . $h['nama_kerusakan']) ?></strong>
                            </td>
                            <td><span class="badge <?= urgencyBadgeClass($h['tingkat_urgensi']) ?>"><?= e($h['tingkat_urgensi']) ?></span></td>
                            <td>
                                <strong><?= number_format((float) $h['skor_kecocokan'], 1) ?>%</strong>
                                <div class="progress-track">
                                    <div class="progress-fill" style="width: <?= min(100, (float) $h['skor_kecocokan']) ?>%;"></div>
                                </div>
                            </td>
                            <td><?= (int) $h['jumlah_gejala_cocok'] ?> / <?= (int) $h['total_gejala_aturan'] ?> gejala</td>
                            <td style="font-size:0.85rem;"><?= e($h['solusi_perbaikan']) ?></td>
                            <td style="white-space:nowrap; font-size:0.85rem;">
                                <?= formatRupiah((int) $h['estimasi_biaya_min']) ?><br>
                                s/d <?= formatRupiah((int) $h['estimasi_biaya_max']) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<!-- OUTPUT 3: REKOMENDASI PERAWATAN MOTOR -->
<div class="card">
    <div class="card-header">
        <div>
            <h3 class="card-title">Output Rekomendasi Perawatan Berkala Motor (<?= e($konsultasi['jenis_transmisi']) ?>)</h3>
            <div style="font-size:0.85rem; color:var(--muted);">
                Dihitung otomatis berdasarkan odometer <strong><?= number_format((int) $konsultasi['kilometer_saat_ini'], 0, ',', '.') ?> km</strong>
                dan jeda servis <strong><?= (int) $konsultasi['bulan_sejak_servis'] ?> bulan</strong>.
            </div>
        </div>
        <div style="text-align:right;">
            <span class="badge <?= $jumlahSegera > 0 ? 'badge-danger' : 'badge-success' ?>">
                <?= $jumlahSegera ?> Item Segera Diservis
            </span>
            <div style="font-size:0.82rem; color:var(--muted); margin-top:4px;">
                Estimasi Biaya Prioritas: <strong><?= formatRupiah($totalBiayaSegera) ?></strong>
            </div>
        </div>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Status Kebutuhan</th>
                    <th>Paket Perawatan</th>
                    <th>Interval Standar</th>
                    <th>Alasan Rekomendasi</th>
                    <th>Estimasi Biaya</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($daftarPerawatan as $p): ?>
                    <tr>
                        <td>
                            <span class="badge <?= kebutuhanBadgeClass($p['status_kebutuhan']) ?>">
                                <?= e($p['status_kebutuhan']) ?>
                            </span>
                            <div style="font-size:0.76rem; color:var(--muted); margin-top:4px;">Prioritas: <?= e($p['prioritas']) ?></div>
                        </td>
                        <td>
                            <strong><?= e($p['kode_perawatan'] . ' - ' . $p['nama_perawatan']) ?></strong>
                            <div style="font-size:0.8rem; color:var(--muted);"><?= e($p['keterangan']) ?></div>
                        </td>
                        <td style="white-space:nowrap;">
                            Setiap <?= number_format((int) $p['interval_km'], 0, ',', '.') ?> km<br>
                            <small style="color:var(--muted);">atau <?= (int) $p['interval_bulan'] ?> bulan</small>
                        </td>
                        <td style="font-size:0.86rem;"><?= e($p['alasan_rekomendasi']) ?></td>
                        <td style="white-space:nowrap; font-weight:600;"><?= formatRupiah((int) $p['estimasi_biaya']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ($isAdminUser): ?>
<div class="card no-print">
    <div class="card-header">
        <h3 class="card-title">Panel Tindak Lanjut Mekanik / Admin</h3>
    </div>
    <form method="post">
        <?= csrfField() ?>
        <div class="form-row">
            <div class="form-group">
                <label for="status_penanganan">Status Penanganan</label>
                <select id="status_penanganan" name="status_penanganan">
                    <?php foreach (['Menunggu Review', 'Selesai Diagnosa', 'Sudah Diservis'] as $st): ?>
                        <option value="<?= $st ?>" <?= $konsultasi['status_penanganan'] === $st ? 'selected' : '' ?>><?= $st ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="catatan_mekanik">Catatan Pemeriksaan Mekanik</label>
                <textarea id="catatan_mekanik" name="catatan_mekanik" rows="2" placeholder="Tambahkan catatan hasil pengecekan fisik di bengkel..."><?= e($konsultasi['catatan_mekanik'] ?? '') ?></textarea>
            </div>
        </div>
        <button type="submit" class="btn btn-primary">Simpan Status &amp; Catatan Mekanik</button>
    </form>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
