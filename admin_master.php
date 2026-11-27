<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
requireAdmin();

$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'add_gejala') {
            $kode = strtoupper(trim($_POST['kode_gejala'] ?? ''));
            $kategori = $_POST['kategori'] ?? 'Mesin';
            $nama = trim($_POST['nama_gejala'] ?? '');
            $desk = trim($_POST['deskripsi'] ?? '');
            if ($kode === '' || $nama === '') {
                throw new InvalidArgumentException('Kode dan nama gejala wajib diisi.');
            }
            $stmt = $pdo->prepare('INSERT INTO gejala (kode_gejala, kategori, nama_gejala, deskripsi) VALUES (?, ?, ?, ?)');
            $stmt->execute([$kode, $kategori, $nama, $desk !== '' ? $desk : null]);
            setFlash('success', 'Gejala baru berhasil ditambahkan.');
        } elseif ($action === 'delete_gejala') {
            $id = (int) ($_POST['id'] ?? 0);
            $stmt = $pdo->prepare('DELETE FROM gejala WHERE id = ?');
            $stmt->execute([$id]);
            setFlash('success', 'Gejala berhasil dihapus.');
        } elseif ($action === 'add_kerusakan') {
            $kode = strtoupper(trim($_POST['kode_kerusakan'] ?? ''));
            $nama = trim($_POST['nama_kerusakan'] ?? '');
            $urgensi = $_POST['tingkat_urgensi'] ?? 'Sedang';
            $desk = trim($_POST['deskripsi'] ?? '');
            $solusi = trim($_POST['solusi_perbaikan'] ?? '');
            $minBiaya = max(0, (int) ($_POST['estimasi_biaya_min'] ?? 0));
            $maxBiaya = max($minBiaya, (int) ($_POST['estimasi_biaya_max'] ?? 0));

            if ($kode === '' || $nama === '' || $desk === '' || $solusi === '') {
                throw new InvalidArgumentException('Semua kolom kerusakan dan solusi wajib diisi.');
            }
            $stmt = $pdo->prepare(
                'INSERT INTO kerusakan (kode_kerusakan, nama_kerusakan, tingkat_urgensi, deskripsi, solusi_perbaikan, estimasi_biaya_min, estimasi_biaya_max)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([$kode, $nama, $urgensi, $desk, $solusi, $minBiaya, $maxBiaya]);
            setFlash('success', 'Jenis kerusakan baru berhasil ditambahkan.');
        } elseif ($action === 'delete_kerusakan') {
            $id = (int) ($_POST['id'] ?? 0);
            $stmt = $pdo->prepare('DELETE FROM kerusakan WHERE id = ?');
            $stmt->execute([$id]);
            setFlash('success', 'Data kerusakan berhasil dihapus.');
        } elseif ($action === 'add_aturan') {
            $kerusakanId = (int) ($_POST['kerusakan_id'] ?? 0);
            $gejalaId = (int) ($_POST['gejala_id'] ?? 0);
            $bobot = max(0.1, min(5.0, (float) ($_POST['bobot'] ?? 1.0)));

            if ($kerusakanId <= 0 || $gejalaId <= 0) {
                throw new InvalidArgumentException('Pilih kerusakan dan gejala terlebih dahulu.');
            }
            $stmt = $pdo->prepare(
                'INSERT INTO aturan_diagnosa (kerusakan_id, gejala_id, bobot)
                 VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE bobot = VALUES(bobot)'
            );
            $stmt->execute([$kerusakanId, $gejalaId, $bobot]);
            setFlash('success', 'Aturan diagnosa berhasil disimpan.');
        } elseif ($action === 'delete_aturan') {
            $id = (int) ($_POST['id'] ?? 0);
            $stmt = $pdo->prepare('DELETE FROM aturan_diagnosa WHERE id = ?');
            $stmt->execute([$id]);
            setFlash('success', 'Aturan diagnosa berhasil dihapus.');
        }
    } catch (Throwable $e) {
        setFlash('error', 'Terjadi kesalahan: ' . $e->getMessage());
    }

    header('Location: admin_master.php');
    exit;
}

$gejalaList = $pdo->query('SELECT * FROM gejala ORDER BY kode_gejala ASC')->fetchAll();
$kerusakanList = $pdo->query('SELECT * FROM kerusakan ORDER BY kode_kerusakan ASC')->fetchAll();
$aturanList = $pdo->query(
    'SELECT a.id, a.bobot, k.kode_kerusakan, k.nama_kerusakan, g.kode_gejala, g.nama_gejala
     FROM aturan_diagnosa a
     JOIN kerusakan k ON a.kerusakan_id = k.id
     JOIN gejala g ON a.gejala_id = g.id
     ORDER BY k.kode_kerusakan ASC, g.kode_gejala ASC'
)->fetchAll();

$pageTitle = 'Master Gejala, Kerusakan & Aturan';
$pageSubtitle = 'Kelola basis pengetahuan sistem pakar (Forward Chaining) untuk diagnosa motor';
require_once __DIR__ . '/includes/header.php';
?>

<div class="grid-2">
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Tambah Gejala Baru</h3>
        </div>
        <form method="post">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="add_gejala">
            <div class="form-row">
                <div class="form-group">
                    <label for="kode_gejala">Kode Gejala</label>
                    <input type="text" id="kode_gejala" name="kode_gejala" placeholder="Contoh: G19" required>
                </div>
                <div class="form-group">
                    <label for="kategori">Kategori</label>
                    <select id="kategori" name="kategori">
                        <?php foreach (['Mesin', 'Kelistrikan', 'CVT / Transmisi', 'Rem & Kaki-kaki', 'Bahan Bakar'] as $kat): ?>
                            <option value="<?= $kat ?>"><?= $kat ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label for="nama_gejala">Nama Gejala</label>
                <input type="text" id="nama_gejala" name="nama_gejala" placeholder="Tuliskan keluhan / gejala motor" required>
            </div>
            <div class="form-group">
                <label for="deskripsi_gejala">Deskripsi Singkat</label>
                <input type="text" id="deskripsi_gejala" name="deskripsi" placeholder="Penjelasan tambahan (opsional)">
            </div>
            <button type="submit" class="btn btn-primary">Simpan Gejala</button>
        </form>
    </div>

    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Tambah Aturan Diagnosa (Rule Base)</h3>
        </div>
        <form method="post">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="add_aturan">
            <div class="form-group">
                <label for="kerusakan_id">Kerusakan</label>
                <select id="kerusakan_id" name="kerusakan_id" required>
                    <?php foreach ($kerusakanList as $k): ?>
                        <option value="<?= (int) $k['id'] ?>"><?= e($k['kode_kerusakan'] . ' - ' . $k['nama_kerusakan']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="gejala_id">Gejala Terkait</label>
                <select id="gejala_id" name="gejala_id" required>
                    <?php foreach ($gejalaList as $g): ?>
                        <option value="<?= (int) $g['id'] ?>"><?= e($g['kode_gejala'] . ' - ' . $g['nama_gejala']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="bobot">Bobot Gejala (0.5 - 3.0)</label>
                <input type="number" id="bobot" name="bobot" step="0.1" min="0.1" max="5" value="1.2" required>
            </div>
            <button type="submit" class="btn btn-primary">Simpan Aturan</button>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Tambah Jenis Kerusakan &amp; Solusi</h3>
    </div>
    <form method="post">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="add_kerusakan">
        <div class="form-row">
            <div class="form-group">
                <label for="kode_kerusakan">Kode Kerusakan</label>
                <input type="text" id="kode_kerusakan" name="kode_kerusakan" placeholder="Contoh: K09" required>
            </div>
            <div class="form-group">
                <label for="nama_kerusakan">Nama Kerusakan</label>
                <input type="text" id="nama_kerusakan" name="nama_kerusakan" placeholder="Nama kerusakan kendaraan" required>
            </div>
            <div class="form-group">
                <label for="tingkat_urgensi">Tingkat Urgensi</label>
                <select id="tingkat_urgensi" name="tingkat_urgensi">
                    <?php foreach (['Rendah', 'Sedang', 'Tinggi', 'Darurat'] as $urg): ?>
                        <option value="<?= $urg ?>"><?= $urg ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label for="estimasi_biaya_min">Estimasi Biaya Min (Rp)</label>
                <input type="number" id="estimasi_biaya_min" name="estimasi_biaya_min" min="0" value="50000" required>
            </div>
            <div class="form-group">
                <label for="estimasi_biaya_max">Estimasi Biaya Max (Rp)</label>
                <input type="number" id="estimasi_biaya_max" name="estimasi_biaya_max" min="0" value="200000" required>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label for="deskripsi_kerusakan">Deskripsi Kerusakan</label>
                <textarea id="deskripsi_kerusakan" name="deskripsi" rows="2" required></textarea>
            </div>
            <div class="form-group">
                <label for="solusi_perbaikan">Solusi Perbaikan</label>
                <textarea id="solusi_perbaikan" name="solusi_perbaikan" rows="2" required></textarea>
            </div>
        </div>
        <button type="submit" class="btn btn-primary">Simpan Data Kerusakan</button>
    </form>
</div>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Daftar Aturan Diagnosa (<?= count($aturanList) ?>)</h3>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Kerusakan</th>
                    <th>Gejala</th>
                    <th>Bobot</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($aturanList as $a): ?>
                    <tr>
                        <td><strong><?= e($a['kode_kerusakan']) ?></strong> - <?= e($a['nama_kerusakan']) ?></td>
                        <td><code><?= e($a['kode_gejala']) ?></code> <?= e($a['nama_gejala']) ?></td>
                        <td><?= number_format((float) $a['bobot'], 2) ?></td>
                        <td>
                            <form method="post" onsubmit="return confirm('Hapus aturan ini?');" style="display:inline;">
                                <?= csrfField() ?>
                                <input type="hidden" name="action" value="delete_aturan">
                                <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                                <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Master Gejala (<?= count($gejalaList) ?>)</h3>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Kode &amp; Kategori</th>
                        <th>Gejala</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($gejalaList as $g): ?>
                        <tr>
                            <td>
                                <strong><?= e($g['kode_gejala']) ?></strong><br>
                                <small style="color:var(--muted);"><?= e($g['kategori']) ?></small>
                            </td>
                            <td><?= e($g['nama_gejala']) ?></td>
                            <td>
                                <form method="post" onsubmit="return confirm('Hapus gejala ini?');" style="display:inline;">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="delete_gejala">
                                    <input type="hidden" name="id" value="<?= (int) $g['id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Master Kerusakan (<?= count($kerusakanList) ?>)</h3>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Kode &amp; Kerusakan</th>
                        <th>Urgensi &amp; Biaya</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($kerusakanList as $k): ?>
                        <tr>
                            <td>
                                <strong><?= e($k['kode_kerusakan'] . ' - ' . $k['nama_kerusakan']) ?></strong>
                                <div style="font-size:0.8rem; color:var(--muted);"><?= e($k['solusi_perbaikan']) ?></div>
                            </td>
                            <td>
                                <span class="badge <?= urgencyBadgeClass($k['tingkat_urgensi']) ?>"><?= e($k['tingkat_urgensi']) ?></span>
                                <div style="font-size:0.78rem; margin-top:4px; white-space:nowrap;">
                                    <?= formatRupiah((int) $k['estimasi_biaya_min']) ?> - <?= formatRupiah((int) $k['estimasi_biaya_max']) ?>
                                </div>
                            </td>
                            <td>
                                <form method="post" onsubmit="return confirm('Hapus kerusakan ini?');" style="display:inline;">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="delete_kerusakan">
                                    <input type="hidden" name="id" value="<?= (int) $k['id'] ?>">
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
