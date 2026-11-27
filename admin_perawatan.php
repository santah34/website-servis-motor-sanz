<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
requireAdmin();

$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'save') {
            $kode = strtoupper(trim($_POST['kode_perawatan'] ?? ''));
            $nama = trim($_POST['nama_perawatan'] ?? '');
            $transmisi = $_POST['jenis_transmisi'] ?? 'Semua';
            $intervalKm = max(500, (int) ($_POST['interval_km'] ?? 2500));
            $intervalBulan = max(1, (int) ($_POST['interval_bulan'] ?? 2));
            $prioritas = $_POST['prioritas'] ?? 'Wajib';
            $biaya = max(0, (int) ($_POST['estimasi_biaya'] ?? 0));
            $ket = trim($_POST['keterangan'] ?? '');

            if ($kode === '' || $nama === '' || $ket === '') {
                throw new InvalidArgumentException('Kode, nama paket perawatan, dan keterangan wajib diisi.');
            }

            $stmt = $pdo->prepare(
                'INSERT INTO paket_perawatan (kode_perawatan, nama_perawatan, jenis_transmisi, interval_km, interval_bulan, prioritas, estimasi_biaya, keterangan)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE
                    nama_perawatan = VALUES(nama_perawatan),
                    jenis_transmisi = VALUES(jenis_transmisi),
                    interval_km = VALUES(interval_km),
                    interval_bulan = VALUES(interval_bulan),
                    prioritas = VALUES(prioritas),
                    estimasi_biaya = VALUES(estimasi_biaya),
                    keterangan = VALUES(keterangan)'
            );
            $stmt->execute([$kode, $nama, $transmisi, $intervalKm, $intervalBulan, $prioritas, $biaya, $ket]);
            setFlash('success', 'Paket perawatan berkala berhasil disimpan.');
        } elseif ($action === 'delete') {
            $id = (int) ($_POST['id'] ?? 0);
            $stmt = $pdo->prepare('DELETE FROM paket_perawatan WHERE id = ?');
            $stmt->execute([$id]);
            setFlash('success', 'Paket perawatan berhasil dihapus.');
        }
    } catch (Throwable $e) {
        setFlash('error', 'Terjadi kesalahan: ' . $e->getMessage());
    }

    header('Location: admin_perawatan.php');
    exit;
}

$paketList = $pdo->query('SELECT * FROM paket_perawatan ORDER BY kode_perawatan ASC')->fetchAll();

$pageTitle = 'Master Paket Perawatan';
$pageSubtitle = 'Kelola standar interval KM, bulan servis, dan estimasi biaya perawatan berkala';
require_once __DIR__ . '/includes/header.php';
?>

<div class="grid-2" style="grid-template-columns: 1fr 1.45fr;">
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Tambah / Perbarui Paket Perawatan</h3>
        </div>
        <form method="post">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="save">
            <div class="form-row">
                <div class="form-group">
                    <label for="kode_perawatan">Kode Paket</label>
                    <input type="text" id="kode_perawatan" name="kode_perawatan" placeholder="Contoh: P11" required>
                </div>
                <div class="form-group">
                    <label for="jenis_transmisi">Untuk Transmisi</label>
                    <select id="jenis_transmisi" name="jenis_transmisi">
                        <?php foreach (['Semua', 'Matic', 'Bebek', 'Sport'] as $tr): ?>
                            <option value="<?= $tr ?>"><?= $tr ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label for="nama_perawatan">Nama Paket Perawatan</label>
                <input type="text" id="nama_perawatan" name="nama_perawatan" placeholder="Contoh: Penggantian Kampas Kopling" required>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="interval_km">Interval KM</label>
                    <input type="number" id="interval_km" name="interval_km" min="500" value="4000" required>
                </div>
                <div class="form-group">
                    <label for="interval_bulan">Interval Bulan</label>
                    <input type="number" id="interval_bulan" name="interval_bulan" min="1" value="4" required>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="prioritas">Prioritas</label>
                    <select id="prioritas" name="prioritas">
                        <?php foreach (['Wajib', 'Disarankan', 'Opsional'] as $pr): ?>
                            <option value="<?= $pr ?>"><?= $pr ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="estimasi_biaya">Estimasi Biaya (Rp)</label>
                    <input type="number" id="estimasi_biaya" name="estimasi_biaya" min="0" value="50000" required>
                </div>
            </div>
            <div class="form-group">
                <label for="keterangan">Keterangan Manfaat</label>
                <textarea id="keterangan" name="keterangan" rows="2" placeholder="Fungsi perawatan bagi kendaraan..." required></textarea>
            </div>
            <button type="submit" class="btn btn-primary">Simpan Paket Perawatan</button>
        </form>
    </div>

    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Daftar Paket Perawatan Berkala (<?= count($paketList) ?>)</h3>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Kode &amp; Paket</th>
                        <th>Transmisi</th>
                        <th>Interval</th>
                        <th>Biaya</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($paketList as $p): ?>
                        <tr>
                            <td>
                                <strong><?= e($p['kode_perawatan'] . ' - ' . $p['nama_perawatan']) ?></strong>
                                <div style="font-size:0.8rem; color:var(--muted);"><?= e($p['keterangan']) ?></div>
                            </td>
                            <td>
                                <span class="badge badge-info"><?= e($p['jenis_transmisi']) ?></span><br>
                                <small style="color:var(--muted);"><?= e($p['prioritas']) ?></small>
                            </td>
                            <td style="white-space:nowrap;">
                                <?= number_format((int) $p['interval_km'], 0, ',', '.') ?> km<br>
                                <small style="color:var(--muted);"><?= (int) $p['interval_bulan'] ?> bulan</small>
                            </td>
                            <td style="white-space:nowrap;"><?= formatRupiah((int) $p['estimasi_biaya']) ?></td>
                            <td>
                                <form method="post" onsubmit="return confirm('Hapus paket perawatan ini?');" style="display:inline;">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
