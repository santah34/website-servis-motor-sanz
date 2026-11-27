<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
requireLogin();

$pdo = getDB();
$user = currentUser();
$isAdminUser = isAdmin();

// Ambil daftar kendaraan milik user (atau semua jika admin)
if ($isAdminUser) {
    $kendaraanList = $pdo->query(
        'SELECT m.*, u.nama_lengkap FROM kendaraan m JOIN users u ON m.user_id = u.id ORDER BY m.created_at DESC'
    )->fetchAll();
} else {
    $stmtK = $pdo->prepare('SELECT * FROM kendaraan WHERE user_id = ? ORDER BY created_at DESC');
    $stmtK->execute([$user['id']]);
    $kendaraanList = $stmtK->fetchAll();
}

// Ambil daftar gejala dikelompokkan per kategori
$gejalaRows = $pdo->query('SELECT * FROM gejala ORDER BY kategori ASC, kode_gejala ASC')->fetchAll();
$gejalaByKategori = [];
foreach ($gejalaRows as $g) {
    $gejalaByKategori[$g['kategori']][] = $g;
}

$selectedKendaraanId = (int) ($_GET['kendaraan_id'] ?? $_POST['kendaraan_id'] ?? ($kendaraanList[0]['id'] ?? 0));
$selectedGejala = array_map('intval', $_POST['gejala'] ?? []);
$kmInput = $_POST['kilometer_saat_ini'] ?? '';
$bulanInput = (int) ($_POST['bulan_sejak_servis'] ?? 2);
$keluhanTambahan = $_POST['keluhan_tambahan'] ?? ($_GET['keluhan'] ?? '');
$errorMsg = '';

// Prefill KM dari motor terpilih saat GET
if ($_SERVER['REQUEST_METHOD'] !== 'POST' && $selectedKendaraanId > 0) {
    foreach ($kendaraanList as $k) {
        if ((int) $k['id'] === $selectedKendaraanId) {
            $kmInput = (string) $k['kilometer_terakhir'];
            break;
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $kmSaatIni = max(0, (int) $kmInput);
    $bulanServis = max(0, min(60, $bulanInput));

    if ($selectedKendaraanId <= 0) {
        $errorMsg = 'Silakan pilih kendaraan motor terlebih dahulu.';
    } elseif (empty($selectedGejala)) {
        $errorMsg = 'Silakan centang minimal 1 gejala kerusakan yang dialami motor Anda.';
    } else {
        try {
            $konsultasiId = prosesDiagnosaDanPerawatan(
                $pdo,
                $user['id'],
                $selectedKendaraanId,
                $kmSaatIni,
                $bulanServis,
                $selectedGejala,
                $keluhanTambahan,
                $isAdminUser
            );
            setFlash('success', 'Konsultasi berhasil diproses! Berikut hasil diagnosa dan rekomendasi perawatan motor Anda.');
            header('Location: konsultasi_hasil.php?id=' . $konsultasiId);
            exit;
        } catch (Throwable $e) {
            $errorMsg = $e->getMessage();
        }
    }
}

$pageTitle = 'Input Konsultasi Kerusakan';
$pageSubtitle = 'Masukkan kondisi odometer, riwayat servis, dan pilih gejala yang dirasakan pada motor';
require_once __DIR__ . '/includes/header.php';
?>

<?php if ($errorMsg !== ''): ?>
    <div class="alert alert-error"><?= e($errorMsg) ?></div>
<?php endif; ?>

<?php if (empty($kendaraanList)): ?>
    <div class="card">
        <div class="empty-state">
            <h3>Anda Belum Memiliki Data Motor</h3>
            <p>Untuk melakukan input konsultasi kerusakan dan rekomendasi perawatan, silakan tambahkan data motor terlebih dahulu.</p>
            <a href="kendaraan.php" class="btn btn-primary">+ Tambah Data Motor Sekarang</a>
        </div>
    </div>
<?php else: ?>
    <form method="post">
        <?= csrfField() ?>

        <div class="card">
            <div class="card-header">
                <h3 class="card-title">1. Data Kendaraan &amp; Kondisi Odometer</h3>
                <a href="kendaraan.php" class="btn btn-outline btn-sm">+ Tambah Motor Lain</a>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="kendaraan_id">Pilih Motor</label>
                    <select id="kendaraan_id" name="kendaraan_id" required>
                        <?php foreach ($kendaraanList as $m): ?>
                            <option value="<?= (int) $m['id'] ?>"
                                    data-km="<?= (int) $m['kilometer_terakhir'] ?>"
                                    <?= (int) $m['id'] === $selectedKendaraanId ? 'selected' : '' ?>>
                                <?= e($m['merk'] . ' ' . $m['tipe_motor'] . ' (' . $m['jenis_transmisi'] . ') - ' . $m['no_polisi']) ?>
                                <?= $isAdminUser && isset($m['nama_lengkap']) ? ' [' . e($m['nama_lengkap']) . ']' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="kilometer_saat_ini">Kilometer Odometer Saat Ini (KM)</label>
                    <input type="number" id="kilometer_saat_ini" name="kilometer_saat_ini" min="0"
                           data-autofilled="1"
                           value="<?= e((string) $kmInput) ?>" placeholder="Contoh: 14500" required>
                </div>

                <div class="form-group">
                    <label for="bulan_sejak_servis">Jarak Waktu Sejak Servis Terakhir (Bulan)</label>
                    <input type="number" id="bulan_sejak_servis" name="bulan_sejak_servis" min="0" max="60"
                           value="<?= (int) $bulanInput ?>" required>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <div>
                    <h3 class="card-title">2. Pilih Gejala Kerusakan yang Dialami</h3>
                    <div style="font-size:0.85rem; color:var(--muted);">Centang semua gejala yang sesuai agar sistem Forward Chaining menghitung tingkat kecocokan secara akurat.</div>
                </div>
                <span class="badge badge-info">Gejala Dipilih: <strong id="selectedSymptomCount"><?= count($selectedGejala) ?></strong></span>
            </div>

            <?php foreach ($gejalaByKategori as $kategori => $items): ?>
                <div class="symptom-category">
                    <div class="symptom-category-head">
                        <span>Kategori: <?= e($kategori) ?></span>
                        <span class="badge badge-neutral"><?= count($items) ?> Gejala</span>
                    </div>
                    <div class="symptom-list">
                        <?php foreach ($items as $g): ?>
                            <?php $isChecked = in_array((int) $g['id'], $selectedGejala, true); ?>
                            <label class="symptom-item <?= $isChecked ? 'checked' : '' ?>">
                                <input type="checkbox"
                                       class="symptom-checkbox"
                                       name="gejala[]"
                                       value="<?= (int) $g['id'] ?>"
                                       <?= $isChecked ? 'checked' : '' ?>>
                                <div>
                                    <div class="symptom-code"><?= e($g['kode_gejala']) ?></div>
                                    <div style="font-weight:600; font-size:0.9rem;"><?= e($g['nama_gejala']) ?></div>
                                    <?php if (!empty($g['deskripsi'])): ?>
                                        <div style="font-size:0.8rem; color:var(--muted); margin-top:2px;"><?= e($g['deskripsi']) ?></div>
                                    <?php endif; ?>
                                </div>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>

            <div class="form-group" style="margin-top:16px;">
                <label for="keluhan_tambahan">Catatan / Keluhan Tambahan (Opsional)</label>
                <textarea id="keluhan_tambahan" name="keluhan_tambahan" rows="3" placeholder="Tuliskan detail tambahan, misalnya bunyi muncul saat kecepatan 40 km/jam atau setelah kehujanan..."><?= e($keluhanTambahan) ?></textarea>
            </div>

            <div style="display:flex; gap:12px; justify-content:flex-end; flex-wrap:wrap; margin-top:18px;">
                <a href="dashboard.php" class="btn btn-outline">Batal</a>
                <button type="submit" class="btn btn-primary">Proses Diagnosa &amp; Rekomendasi Perawatan</button>
            </div>
        </div>
    </form>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
