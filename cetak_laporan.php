<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
requireLogin();

$pdo  = getDB();
$user = currentUser();
$id   = (int) ($_GET['id'] ?? 0);

if ($id <= 0) {
    setFlash('error', 'ID konsultasi tidak valid.');
    header('Location: riwayat.php');
    exit;
}

// Ambil header konsultasi (validasi kepemilikan)
$sql = 'SELECT k.*, u.nama_lengkap, u.no_hp, u.email,
               m.merk, m.tipe_motor, m.jenis_transmisi, m.tahun_pembuatan, m.no_polisi,
               kr.nama_kerusakan AS utama_nama, kr.kode_kerusakan AS utama_kode,
               kr.tingkat_urgensi AS utama_urgensi, kr.deskripsi AS utama_deskripsi,
               kr.solusi_perbaikan AS utama_solusi,
               kr.estimasi_biaya_min AS utama_biaya_min, kr.estimasi_biaya_max AS utama_biaya_max
        FROM konsultasi k
        JOIN users u ON k.user_id = u.id
        JOIN kendaraan m ON k.kendaraan_id = m.id
        LEFT JOIN kerusakan kr ON k.kerusakan_utama_id = kr.id
        WHERE k.id = ?';
if (!isAdmin()) {
    $sql .= ' AND k.user_id = ?';
}
$stmtH = $pdo->prepare($sql);
$stmtH->execute(isAdmin() ? [$id] : [$id, $user['id']]);
$konsultasi = $stmtH->fetch();

if (!$konsultasi) {
    setFlash('error', 'Data tidak ditemukan.');
    header('Location: riwayat.php');
    exit;
}

$stmtG = $pdo->prepare(
    'SELECT g.* FROM konsultasi_gejala kg JOIN gejala g ON kg.gejala_id = g.id
     WHERE kg.konsultasi_id = ? ORDER BY g.kode_gejala'
);
$stmtG->execute([$id]);
$gejala = $stmtG->fetchAll();

$stmtH2 = $pdo->prepare(
    'SELECT kh.*, kr.kode_kerusakan, kr.nama_kerusakan, kr.tingkat_urgensi,
            kr.solusi_perbaikan, kr.estimasi_biaya_min, kr.estimasi_biaya_max
     FROM konsultasi_hasil kh JOIN kerusakan kr ON kh.kerusakan_id = kr.id
     WHERE kh.konsultasi_id = ? ORDER BY kh.skor_kecocokan DESC'
);
$stmtH2->execute([$id]);
$hasil = $stmtH2->fetchAll();

$stmtP = $pdo->prepare(
    'SELECT kp.*, pp.kode_perawatan, pp.nama_perawatan, pp.interval_km,
            pp.interval_bulan, pp.prioritas, pp.estimasi_biaya, pp.keterangan
     FROM konsultasi_perawatan kp JOIN paket_perawatan pp ON kp.paket_perawatan_id = pp.id
     WHERE kp.konsultasi_id = ?
     ORDER BY FIELD(kp.status_kebutuhan,"Segera Ganti / Servis","Jadwal Dekat","Pantau Berkala")'
);
$stmtP->execute([$id]);
$perawatan = $stmtP->fetchAll();

$totalSegera = 0;
$jmlSegera   = 0;
foreach ($perawatan as $p) {
    if ($p['status_kebutuhan'] === 'Segera Ganti / Servis') {
        $totalSegera += (int)$p['estimasi_biaya'];
        $jmlSegera++;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Laporan - <?= e($konsultasi['kode_konsultasi']) ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        body { background: #fff; padding: 0; }
        .page-shell { max-width: 100%; border-radius: 0; box-shadow: none; border: none; }
        @media screen {
            .print-topbar {
                position: sticky; top: 0; background: var(--surface);
                border-bottom: 2px solid var(--border); padding: 12px 24px;
                display: flex; align-items: center; justify-content: space-between; gap: 12px;
                z-index: 10; flex-wrap: wrap;
            }
        }
        @media print {
            .print-topbar { display: none !important; }
            .page-shell { max-width: 100%; }
        }
        .laporan-header {
            background: linear-gradient(135deg, #981d24, #b62830);
            color: #fff;
            padding: 24px 32px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            flex-wrap: wrap;
        }
        .laporan-logo { font-size: 1.6rem; font-weight: 900; color: #fff; }
        .laporan-logo small { display: block; font-size: 0.75rem; font-weight: 400; color: #fde8e9; margin-top: 2px; }
        .laporan-meta { text-align: right; font-size: 0.84rem; color: #fde8e9; }
        .laporan-meta strong { color: #fff; }
        .laporan-body { padding: 24px 32px; }
        .section-title {
            font-size: 1rem; font-weight: 800; color: var(--primary);
            border-bottom: 2px solid var(--primary); padding-bottom: 6px; margin: 22px 0 12px;
            text-transform: uppercase; letter-spacing: 0.04em;
        }
        .info-grid {
            display: grid; grid-template-columns: repeat(2, 1fr); gap: 8px 20px;
            font-size: 0.88rem;
        }
        .info-row { display: flex; gap: 8px; }
        .info-label { color: var(--muted); min-width: 130px; }
        .info-val { font-weight: 700; color: var(--text); }
        .footer-bengkel {
            border-top: 1.5px solid var(--border);
            padding: 20px 32px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            font-size: 0.84rem;
        }
        .ttd-box {
            border: 1px dashed var(--border);
            border-radius: 10px;
            padding: 10px 14px;
            text-align: center;
        }
        .ttd-box .space { height: 56px; }
    </style>
</head>
<body>
<div class="page-shell">
    <div class="print-topbar no-print">
        <div>
            <strong>Pratinjau Cetak Laporan</strong>
            <span style="font-size:0.82rem;color:var(--muted);margin-left:10px;"><?= e($konsultasi['kode_konsultasi']) ?></span>
        </div>
        <div style="display:flex;gap:8px;">
            <a href="konsultasi_hasil.php?id=<?= $id ?>" class="btn btn-outline btn-sm">&larr; Kembali</a>
            <button onclick="window.print()" class="btn btn-primary btn-sm">🖨 Cetak / Simpan PDF</button>
        </div>
    </div>

    <div class="laporan-header">
        <div>
            <div class="laporan-logo">
                SANZ MECANIC
                <small>Sistem Informasi Konsultasi Kerusakan &amp; Perawatan Motor</small>
            </div>
        </div>
        <div class="laporan-meta">
            <div>Laporan Konsultasi</div>
            <strong><?= e($konsultasi['kode_konsultasi']) ?></strong>
            <div><?= e(formatTanggal($konsultasi['tanggal_konsultasi'])) ?></div>
            <div style="margin-top:6px;">
                Status:
                <span style="background:rgba(255,255,255,0.2);padding:2px 10px;border-radius:999px;font-weight:700;">
                    <?= e($konsultasi['status_penanganan']) ?>
                </span>
            </div>
        </div>
    </div>

    <div class="laporan-body">
        <div class="section-title">Data Kendaraan &amp; Pemilik</div>
        <div class="info-grid">
            <div class="info-row"><span class="info-label">Pemilik</span><span class="info-val"><?= e($konsultasi['nama_lengkap']) ?></span></div>
            <div class="info-row"><span class="info-label">No. HP</span><span class="info-val"><?= e($konsultasi['no_hp'] ?? '-') ?></span></div>
            <div class="info-row"><span class="info-label">Kendaraan</span><span class="info-val"><?= e($konsultasi['merk'] . ' ' . $konsultasi['tipe_motor']) ?> (<?= e($konsultasi['jenis_transmisi']) ?>)</span></div>
            <div class="info-row"><span class="info-label">Tahun</span><span class="info-val"><?= (int)$konsultasi['tahun_pembuatan'] ?></span></div>
            <div class="info-row"><span class="info-label">No. Polisi</span><span class="info-val"><?= e($konsultasi['no_polisi']) ?></span></div>
            <div class="info-row"><span class="info-label">KM Odometer</span><span class="info-val"><?= number_format((int)$konsultasi['kilometer_saat_ini'],0,',','.') ?> km</span></div>
            <div class="info-row"><span class="info-label">Sejak Servis</span><span class="info-val"><?= (int)$konsultasi['bulan_sejak_servis'] ?> bulan</span></div>
        </div>

        <?php if (!empty($gejala)): ?>
        <div class="section-title">Gejala yang Dilaporkan (<?= count($gejala) ?> gejala)</div>
        <div style="display:flex;flex-wrap:wrap;gap:7px;">
            <?php foreach ($gejala as $g): ?>
                <span style="background:var(--blush);border:1px solid var(--blush-2);border-radius:999px;padding:3px 12px;font-size:0.82rem;font-weight:700;color:var(--primary-dark);">
                    <?= e($g['kode_gejala']) ?> - <?= e($g['nama_gejala']) ?>
                </span>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <?php if ($konsultasi['keluhan_tambahan']): ?>
        <div style="margin-top:10px;padding:10px 14px;background:var(--blush);border-radius:10px;font-size:0.88rem;">
            <strong>Keluhan Tambahan:</strong> <?= nl2br(e($konsultasi['keluhan_tambahan'])) ?>
        </div>
        <?php endif; ?>

        <div class="section-title">Hasil Diagnosa</div>
        <?php if ($konsultasi['utama_nama']): ?>
        <div style="border-left:4px solid var(--primary);padding:12px 16px;background:var(--blush);border-radius:0 12px 12px 0;margin-bottom:10px;">
            <div style="font-weight:900;font-size:1.05rem;color:var(--primary);">
                [<?= e($konsultasi['utama_kode']) ?>] <?= e($konsultasi['utama_nama']) ?>
                <span class="badge <?= urgencyBadgeClass($konsultasi['utama_urgensi']) ?>" style="margin-left:8px;"><?= e($konsultasi['utama_urgensi']) ?></span>
                <span style="float:right;font-size:1.3rem;font-weight:900;color:var(--primary);"><?= number_format((float)$konsultasi['persentase_kecocokan'],1) ?>%</span>
            </div>
            <div style="font-size:0.88rem;color:var(--muted);margin-top:5px;"><?= e($konsultasi['utama_deskripsi']) ?></div>
            <div style="font-size:0.88rem;margin-top:8px;"><strong>Solusi:</strong> <?= e($konsultasi['utama_solusi']) ?></div>
            <div style="font-size:0.88rem;margin-top:4px;">
                <strong>Estimasi Biaya:</strong>
                <?= formatRupiah((int)$konsultasi['utama_biaya_min']) ?> &ndash; <?= formatRupiah((int)$konsultasi['utama_biaya_max']) ?>
            </div>
        </div>
        <?php endif; ?>

        <?php if (!empty($hasil)): ?>
        <table style="margin-top:8px;">
            <thead><tr><th>Kerusakan</th><th>Urgensi</th><th>Kecocokan</th><th>Gejala Cocok</th><th>Est. Biaya</th></tr></thead>
            <tbody>
                <?php foreach ($hasil as $i => $h): ?>
                <tr>
                    <td><strong><?= ($i===0?'★ ':'') . e($h['kode_kerusakan'].' - '.$h['nama_kerusakan']) ?></strong></td>
                    <td><span class="badge <?= urgencyBadgeClass($h['tingkat_urgensi']) ?>"><?= e($h['tingkat_urgensi']) ?></span></td>
                    <td><strong><?= number_format((float)$h['skor_kecocokan'],1) ?>%</strong></td>
                    <td><?= (int)$h['jumlah_gejala_cocok'] ?>/<?= (int)$h['total_gejala_aturan'] ?></td>
                    <td><?= formatRupiah((int)$h['estimasi_biaya_min']) ?> - <?= formatRupiah((int)$h['estimasi_biaya_max']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>

        <div class="section-title">Rekomendasi Perawatan Berkala</div>
        <?php if (!empty($perawatan)): ?>
        <table>
            <thead><tr><th>Status</th><th>Paket Perawatan</th><th>Interval</th><th>Alasan</th><th>Est. Biaya</th></tr></thead>
            <tbody>
                <?php foreach ($perawatan as $p): ?>
                <tr>
                    <td><span class="badge <?= kebutuhanBadgeClass($p['status_kebutuhan']) ?>"><?= e($p['status_kebutuhan']) ?></span></td>
                    <td><strong><?= e($p['kode_perawatan'].' - '.$p['nama_perawatan']) ?></strong></td>
                    <td><?= number_format((int)$p['interval_km'],0,',','.') ?> km / <?= (int)$p['interval_bulan'] ?> bln</td>
                    <td style="font-size:0.82rem;"><?= e($p['alasan_rekomendasi']) ?></td>
                    <td style="font-weight:700;"><?= formatRupiah((int)$p['estimasi_biaya']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <div style="text-align:right;margin-top:8px;font-size:0.88rem;">
            <strong>Total Estimasi Biaya Prioritas "Segera": <?= formatRupiah($totalSegera) ?></strong>
        </div>
        <?php endif; ?>

        <?php if (!empty($konsultasi['catatan_mekanik'])): ?>
        <div class="section-title">Catatan Mekanik</div>
        <div style="padding:12px 16px;background:var(--success-soft);border:1px solid #86efac;border-radius:12px;font-size:0.9rem;">
            <?= nl2br(e($konsultasi['catatan_mekanik'])) ?>
        </div>
        <?php endif; ?>

        <div style="margin-top:10px;padding:10px 16px;background:var(--blush);border-radius:10px;font-size:0.78rem;color:var(--muted);">
            * Estimasi biaya bersifat indikatif, dapat berbeda tergantung kondisi kendaraan, harga suku cadang, dan kebijakan bengkel.
        </div>
    </div>

    <div class="footer-bengkel">
        <div>
            <div style="font-weight:800;color:var(--primary);margin-bottom:4px;">SANZ MECANIC</div>
            <div style="font-size:0.82rem;color:var(--muted);">
                Sistem Informasi Konsultasi Kerusakan &amp; Rekomendasi Perawatan Motor<br>
                Dicetak: <?= date('d/m/Y H:i') ?> WIB
            </div>
        </div>
        <div class="ttd-box">
            <div style="font-size:0.8rem;font-weight:700;margin-bottom:4px;">Mekanik / Teknisi</div>
            <div class="space"></div>
            <div style="font-size:0.8rem;border-top:1px solid #ccc;padding-top:4px;">Tanda Tangan &amp; Cap Bengkel</div>
        </div>
    </div>
</div>
</body>
</html>
