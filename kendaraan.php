<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
requireLogin();

$pdo = getDB();
$user = currentUser();
$isAdminUser = isAdmin();

// Proses tambah / ubah / hapus kendaraan
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $id              = (int) ($_POST['id'] ?? 0);
        $merk            = trim($_POST['merk'] ?? '');
        $tipeMotor       = trim($_POST['tipe_motor'] ?? '');
        $jenisTransmisi  = $_POST['jenis_transmisi'] ?? 'Matic';
        $tahunPembuatan  = (int) ($_POST['tahun_pembuatan'] ?? date('Y'));
        $noPolisi        = strtoupper(trim($_POST['no_polisi'] ?? ''));
        $kmTerakhir      = max(0, (int) ($_POST['kilometer_terakhir'] ?? 0));

        if (!in_array($jenisTransmisi, ['Matic', 'Bebek', 'Sport'], true)) {
            $jenisTransmisi = 'Matic';
        }

        if ($merk === '' || $tipeMotor === '' || $noPolisi === '') {
            setFlash('error', 'Merk, tipe motor, dan nomor polisi wajib diisi.');
        } elseif ($tahunPembuatan < 1980 || $tahunPembuatan > ((int) date('Y') + 1)) {
            setFlash('error', 'Tahun pembuatan tidak valid.');
        } else {
            if ($id > 0) {
                if ($isAdminUser) {
                    $stmt = $pdo->prepare(
                        'UPDATE kendaraan SET merk=?, tipe_motor=?, jenis_transmisi=?, tahun_pembuatan=?, no_polisi=?, kilometer_terakhir=? WHERE id=?'
                    );
                    $stmt->execute([$merk, $tipeMotor, $jenisTransmisi, $tahunPembuatan, $noPolisi, $kmTerakhir, $id]);
                } else {
                    $stmt = $pdo->prepare(
                        'UPDATE kendaraan SET merk=?, tipe_motor=?, jenis_transmisi=?, tahun_pembuatan=?, no_polisi=?, kilometer_terakhir=? WHERE id=? AND user_id=?'
                    );
                    $stmt->execute([$merk, $tipeMotor, $jenisTransmisi, $tahunPembuatan, $noPolisi, $kmTerakhir, $id, $user['id']]);
                }
                setFlash('success', 'Data kendaraan berhasil diperbarui.');
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO kendaraan (user_id, merk, tipe_motor, jenis_transmisi, tahun_pembuatan, no_polisi, kilometer_terakhir) VALUES (?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([$user['id'], $merk, $tipeMotor, $jenisTransmisi, $tahunPembuatan, $noPolisi, $kmTerakhir]);
                setFlash('success', 'Data motor baru berhasil ditambahkan.');
            }
            header('Location: kendaraan.php');
            exit;
        }
    } elseif ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($isAdminUser) {
            $stmt = $pdo->prepare('DELETE FROM kendaraan WHERE id = ?');
            $stmt->execute([$id]);
        } else {
            $stmt = $pdo->prepare('DELETE FROM kendaraan WHERE id = ? AND user_id = ?');
            $stmt->execute([$id, $user['id']]);
        }
        setFlash('success', 'Data kendaraan berhasil dihapus.');
        header('Location: kendaraan.php');
        exit;
    }
}

// Ambil data jika sedang mode edit
$editData = null;
if (isset($_GET['edit'])) {
    $editId = (int) $_GET['edit'];
    if ($isAdminUser) {
        $stmtEdit = $pdo->prepare('SELECT * FROM kendaraan WHERE id = ?');
        $stmtEdit->execute([$editId]);
    } else {
        $stmtEdit = $pdo->prepare('SELECT * FROM kendaraan WHERE id = ? AND user_id = ?');
        $stmtEdit->execute([$editId, $user['id']]);
    }
    $editData = $stmtEdit->fetch() ?: null;
}

if ($isAdminUser) {
    $kendaraanList = $pdo->query(
        'SELECT m.*, u.nama_lengkap FROM kendaraan m JOIN users u ON m.user_id = u.id ORDER BY m.created_at DESC'
    )->fetchAll();
} else {
    $stmtList = $pdo->prepare('SELECT * FROM kendaraan WHERE user_id = ? ORDER BY created_at DESC');
    $stmtList->execute([$user['id']]);
    $kendaraanList = $stmtList->fetchAll();
}

$pageTitle = 'Data Motor Saya';
$pageSubtitle = 'Input dan kelola data sepeda motor untuk konsultasi & pemantauan kilometer';
require_once __DIR__ . '/includes/header.php';
?>

<div class="grid-2" style="grid-template-columns: 1fr 1.35fr;">
    <div class="card">
        <div class="card-header">
            <h3 class="card-title"><?= $editData ? 'Edit Data Motor' : 'Input Data Motor Baru' ?></h3>
        </div>
        <form method="post">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= (int) ($editData['id'] ?? 0) ?>">

            <div class="form-row">
                <div class="form-group">
                    <label for="merk">Merk Motor</label>
                    <input type="text" id="merk" name="merk" value="<?= e($editData['merk'] ?? '') ?>" placeholder="Honda, Yamaha, Suzuki..." required>
                </div>
                <div class="form-group">
                    <label for="tipe_motor">Tipe / Model</label>
                    <input type="text" id="tipe_motor" name="tipe_motor" value="<?= e($editData['tipe_motor'] ?? '') ?>" placeholder="Contoh: Beat FI, NMAX, CB150R" required>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="jenis_transmisi">Jenis Transmisi</label>
                    <select id="jenis_transmisi" name="jenis_transmisi" required>
                        <?php foreach (['Matic', 'Bebek', 'Sport'] as $tr): ?>
                            <option value="<?= $tr ?>" <?= ($editData['jenis_transmisi'] ?? 'Matic') === $tr ? 'selected' : '' ?>><?= $tr ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="tahun_pembuatan">Tahun Pembuatan</label>
                    <input type="number" id="tahun_pembuatan" name="tahun_pembuatan" min="1985" max="<?= date('Y') + 1 ?>" value="<?= (int) ($editData['tahun_pembuatan'] ?? date('Y')) ?>" required>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="no_polisi">Nomor Polisi (Plat)</label>
                    <input type="text" id="no_polisi" name="no_polisi" value="<?= e($editData['no_polisi'] ?? '') ?>" placeholder="Contoh: B 1234 ABC" required>
                </div>
                <div class="form-group">
                    <label for="kilometer_terakhir">Kilometer Saat Ini (KM)</label>
                    <input type="number" id="kilometer_terakhir" name="kilometer_terakhir" min="0" value="<?= (int) ($editData['kilometer_terakhir'] ?? 0) ?>" required>
                </div>
            </div>

            <div style="display:flex; gap:10px;">
                <button type="submit" class="btn btn-primary"><?= $editData ? 'Simpan Perubahan' : 'Simpan Data Motor' ?></button>
                <?php if ($editData): ?>
                    <a href="kendaraan.php" class="btn btn-outline">Batal</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Daftar Kendaraan Terdaftar (<?= count($kendaraanList) ?>)</h3>
            <a href="konsultasi_input.php" class="btn btn-primary btn-sm">Konsultasikan Motor</a>
        </div>
        <?php if (empty($kendaraanList)): ?>
            <div class="empty-state">Belum ada data kendaraan. Silakan isi form di samping untuk menambahkan motor Anda.</div>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Kendaraan</th>
                            <th>Transmisi</th>
                            <th>Plat &amp; KM</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($kendaraanList as $row): ?>
                            <tr>
                                <td>
                                    <strong><?= e($row['merk'] . ' ' . $row['tipe_motor']) ?></strong>
                                    <div style="font-size:0.8rem; color:var(--muted);">
                                        Tahun <?= (int) $row['tahun_pembuatan'] ?>
                                        <?= $isAdminUser && isset($row['nama_lengkap']) ? ' &bull; Pemilik: ' . e($row['nama_lengkap']) : '' ?>
                                    </div>
                                </td>
                                <td><span class="badge badge-info"><?= e($row['jenis_transmisi']) ?></span></td>
                                <td>
                                    <code><?= e($row['no_polisi']) ?></code>
                                    <div style="font-size:0.82rem; margin-top:4px;"><?= number_format((int) $row['kilometer_terakhir'], 0, ',', '.') ?> km</div>
                                </td>
                                <td>
                                    <div style="display:flex; gap:6px; flex-wrap:wrap;">
                                        <a href="konsultasi_input.php?kendaraan_id=<?= (int) $row['id'] ?>" class="btn btn-primary btn-sm">Diagnosa</a>
                                        <a href="kendaraan.php?edit=<?= (int) $row['id'] ?>" class="btn btn-outline btn-sm">Edit</a>
                                        <form method="post" onsubmit="return confirm('Hapus data motor ini beserta riwayat konsultasinya?');" style="display:inline;">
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
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
