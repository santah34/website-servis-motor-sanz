<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
requireAdmin();

$pdo  = getDB();
$user = currentUser();

// Aksi: ubah role, reset password, hapus user
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action  = $_POST['action'] ?? '';
    $targetId = (int) ($_POST['user_id'] ?? 0);

    // Jangan izinkan admin hapus/ubah diri sendiri lewat sini
    if ($targetId === $user['id']) {
        setFlash('warning', 'Gunakan halaman Profil untuk mengubah akun Anda sendiri.');
        header('Location: admin_users.php');
        exit;
    }

    if ($action === 'toggle_role' && $targetId > 0) {
        $stmtRole = $pdo->prepare('SELECT role FROM users WHERE id = ?');
        $stmtRole->execute([$targetId]);
        $existing = $stmtRole->fetchColumn();
        $newRole  = $existing === 'admin' ? 'user' : 'admin';
        $pdo->prepare('UPDATE users SET role = ? WHERE id = ?')->execute([$newRole, $targetId]);
        setFlash('success', 'Role pengguna berhasil diubah menjadi ' . $newRole . '.');
    } elseif ($action === 'reset_password' && $targetId > 0) {
        $newHash = password_hash('motor123', PASSWORD_BCRYPT);
        $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([$newHash, $targetId]);
        setFlash('info', 'Password berhasil direset ke: motor123 — minta pengguna segera ganti password.');
    } elseif ($action === 'hapus_user' && $targetId > 0) {
        $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$targetId]);
        setFlash('success', 'Akun pengguna beserta data kendaraan dan konsultasinya berhasil dihapus.');
    }

    header('Location: admin_users.php');
    exit;
}

// Filter & Pencarian
$q = trim($_GET['q'] ?? '');
$roleFilter = $_GET['role'] ?? '';

$sql    = 'SELECT u.*, (SELECT COUNT(*) FROM kendaraan k WHERE k.user_id = u.id) AS jml_motor,
                       (SELECT COUNT(*) FROM konsultasi c WHERE c.user_id = u.id) AS jml_konsul
           FROM users u WHERE 1=1';
$params = [];

if ($q !== '') {
    $sql   .= ' AND (u.nama_lengkap LIKE ? OR u.username LIKE ? OR u.email LIKE ?)';
    $like   = '%' . $q . '%';
    $params = array_merge($params, [$like, $like, $like]);
}
if (in_array($roleFilter, ['admin', 'user'], true)) {
    $sql   .= ' AND u.role = ?';
    $params[] = $roleFilter;
}
$sql .= ' ORDER BY u.created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

$pageTitle    = 'Kelola Pengguna';
$pageSubtitle = 'Manajemen akun pemilik motor dan mekanik terdaftar';
require_once __DIR__ . '/includes/header.php';
?>

<div class="card">
    <form method="get" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end;">
        <div style="flex:1;min-width:220px;">
            <label for="q">Cari Nama / Username / Email</label>
            <input type="text" id="q" name="q" value="<?= e($q) ?>"
                   placeholder="Contoh: budi, admin@...">
        </div>
        <div style="min-width:160px;">
            <label for="role">Filter Role</label>
            <select id="role" name="role">
                <option value="">Semua Role</option>
                <option value="user"  <?= $roleFilter === 'user'  ? 'selected' : '' ?>>Pemilik Motor</option>
                <option value="admin" <?= $roleFilter === 'admin' ? 'selected' : '' ?>>Admin / Mekanik</option>
            </select>
        </div>
        <div style="display:flex;gap:8px;">
            <button type="submit" class="btn btn-secondary">Filter</button>
            <a href="admin_users.php" class="btn btn-outline">Reset</a>
        </div>
    </form>
</div>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Daftar Pengguna (<?= count($users) ?>)</h3>
        <a href="register.php" class="btn btn-primary btn-sm">+ Tambah Pengguna</a>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Pengguna</th>
                    <th>Kontak</th>
                    <th>Role</th>
                    <th>Motor</th>
                    <th>Konsultasi</th>
                    <th>Bergabung</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                    <tr>
                        <td>
                            <div style="display:flex;align-items:center;gap:10px;">
                                <div style="width:36px;height:36px;border-radius:50%;background:var(--primary);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:0.85rem;flex-shrink:0;">
                                    <?= strtoupper(substr($u['nama_lengkap'], 0, 1)) ?>
                                </div>
                                <div>
                                    <strong><?= e($u['nama_lengkap']) ?></strong>
                                    <div style="font-size:0.8rem;color:var(--muted);">@<?= e($u['username']) ?></div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div style="font-size:0.85rem;"><?= e($u['email']) ?></div>
                            <div style="font-size:0.8rem;color:var(--muted);"><?= e($u['no_hp'] ?? '-') ?></div>
                        </td>
                        <td>
                            <span class="badge <?= $u['role'] === 'admin' ? 'badge-danger' : 'badge-info' ?>">
                                <?= $u['role'] === 'admin' ? 'Admin / Mekanik' : 'Pemilik Motor' ?>
                            </span>
                        </td>
                        <td style="text-align:center;">
                            <a href="kendaraan.php" style="font-weight:700;"><?= (int)$u['jml_motor'] ?></a>
                        </td>
                        <td style="text-align:center;">
                            <a href="riwayat.php" style="font-weight:700;"><?= (int)$u['jml_konsul'] ?></a>
                        </td>
                        <td style="font-size:0.82rem;color:var(--muted);">
                            <?= e(formatTanggal($u['created_at'])) ?>
                        </td>
                        <td>
                            <div style="display:flex;gap:5px;flex-wrap:wrap;">
                                <?php if ($u['id'] !== $user['id']): ?>
                                    <form method="post" style="display:inline;">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="toggle_role">
                                        <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                                        <button type="submit" class="btn btn-outline btn-sm"
                                                title="Ubah ke <?= $u['role'] === 'admin' ? 'User' : 'Admin' ?>">
                                            <?= $u['role'] === 'admin' ? '→ User' : '→ Admin' ?>
                                        </button>
                                    </form>
                                    <form method="post" style="display:inline;"
                                          onsubmit="return confirm('Reset password akun ini ke: motor123?');">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="reset_password">
                                        <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                                        <button type="submit" class="btn btn-outline btn-sm">Reset PW</button>
                                    </form>
                                    <form method="post" style="display:inline;"
                                          onsubmit="return confirm('Hapus akun ini beserta semua data motornya?');">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="hapus_user">
                                        <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                                        <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                    </form>
                                <?php else: ?>
                                    <span style="font-size:0.8rem;color:var(--muted);">(Akun Anda)</span>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
