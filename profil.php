<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
requireLogin();

$pdo  = getDB();
$user = currentUser();
$errors = [];
$success = '';

// Reload fresh user data from DB
$stmtUser = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$stmtUser->execute([$user['id']]);
$userData = $stmtUser->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';

    // ---- Update profil umum ----
    if ($action === 'update_profil') {
        $nama  = trim($_POST['nama_lengkap'] ?? '');
        $noHp  = trim($_POST['no_hp'] ?? '');
        $email = trim($_POST['email'] ?? '');

        if ($nama === '') {
            $errors[] = 'Nama lengkap tidak boleh kosong.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Format email tidak valid.';
        } else {
            // Cek duplikat email (selain milik sendiri)
            $stmtDup = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id != ?');
            $stmtDup->execute([$email, $user['id']]);
            if ($stmtDup->fetch()) {
                $errors[] = 'Email sudah digunakan akun lain.';
            }
        }

        if (empty($errors)) {
            $stmtUpd = $pdo->prepare('UPDATE users SET nama_lengkap = ?, email = ?, no_hp = ? WHERE id = ?');
            $stmtUpd->execute([$nama, $email, $noHp !== '' ? $noHp : null, $user['id']]);
            // Refresh session
            $_SESSION['nama_lengkap'] = $nama;
            $_SESSION['email']        = $email;
            $userData['nama_lengkap'] = $nama;
            $userData['email']        = $email;
            $userData['no_hp']        = $noHp;
            $success = 'profil';
            setFlash('success', 'Data profil berhasil diperbarui.');
            header('Location: profil.php');
            exit;
        }
    }

    // ---- Ganti Password ----
    if ($action === 'ganti_password') {
        $currentPass = $_POST['password_lama'] ?? '';
        $newPass     = $_POST['password_baru'] ?? '';
        $konfirmasi  = $_POST['konfirmasi_baru'] ?? '';

        if (!password_verify($currentPass, $userData['password_hash'])) {
            $errors[] = 'Password lama tidak cocok.';
        }
        if (strlen($newPass) < 6) {
            $errors[] = 'Password baru minimal 6 karakter.';
        }
        if ($newPass !== $konfirmasi) {
            $errors[] = 'Konfirmasi password baru tidak cocok.';
        }

        if (empty($errors)) {
            $hash    = password_hash($newPass, PASSWORD_BCRYPT);
            $stmtPwd = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
            $stmtPwd->execute([$hash, $user['id']]);
            setFlash('success', 'Password berhasil diubah. Silakan login kembali.');
            logoutUser();
            header('Location: login.php');
            exit;
        }
    }
}

// Statistik milik user
$stmtMotor = $pdo->prepare('SELECT COUNT(*) FROM kendaraan WHERE user_id = ?');
$stmtMotor->execute([$user['id']]);
$jumlahMotor = (int) $stmtMotor->fetchColumn();

$stmtKonsul = $pdo->prepare('SELECT COUNT(*) FROM konsultasi WHERE user_id = ?');
$stmtKonsul->execute([$user['id']]);
$jumlahKonsul = (int) $stmtKonsul->fetchColumn();

$stmtTerakhir = $pdo->prepare(
    'SELECT k.tanggal_konsultasi, kr.nama_kerusakan
     FROM konsultasi k
     LEFT JOIN kerusakan kr ON k.kerusakan_utama_id = kr.id
     WHERE k.user_id = ?
     ORDER BY k.tanggal_konsultasi DESC LIMIT 1'
);
$stmtTerakhir->execute([$user['id']]);
$konsulTerakhir = $stmtTerakhir->fetch();

$pageTitle    = 'Profil Saya';
$pageSubtitle = 'Kelola data akun, foto profil, dan keamanan password';
require_once __DIR__ . '/includes/header.php';
?>

<div class="stats-grid" style="grid-template-columns:repeat(3,minmax(0,1fr));">
    <div class="stat-card" style="text-align:center;">
        <div style="margin:0 auto 10px;width:72px;height:72px;border-radius:50%;overflow:hidden;border:3px solid var(--primary);box-shadow:0 4px 14px rgba(152,29,36,0.18);">
            <img src="assets/img/profil-mekanik.jpg" alt="Profil" style="width:100%;height:100%;object-fit:cover;object-position:center top;">
        </div>
        <div class="stat-value" style="font-size:1.1rem;"><?= e($userData['nama_lengkap']) ?></div>
        <div class="stat-hint">
            <span class="badge <?= isAdmin() ? 'badge-danger' : 'badge-info' ?>">
                <?= isAdmin() ? 'Admin / Mekanik' : 'Pemilik Motor' ?>
            </span>
        </div>
    </div>
    <div class="stat-card" style="text-align:center;">
        <div class="stat-label">Motor Terdaftar</div>
        <div class="stat-value"><?= $jumlahMotor ?></div>
        <div class="stat-hint"><a href="kendaraan.php">Kelola Motor</a></div>
    </div>
    <div class="stat-card" style="text-align:center;">
        <div class="stat-label">Total Konsultasi</div>
        <div class="stat-value"><?= $jumlahKonsul ?></div>
        <div class="stat-hint">
            <?php if ($konsulTerakhir): ?>
                Terakhir: <?= e(formatTanggal($konsulTerakhir['tanggal_konsultasi'])) ?>
            <?php else: ?>
                <a href="konsultasi_input.php">Mulai Konsultasi</a>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-error">
        <ul style="margin:0; padding-left:18px;">
            <?php foreach ($errors as $err): ?>
                <li><?= e($err) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="grid-2">
    <!-- EDIT PROFIL -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Edit Data Profil</h3>
        </div>
        <form method="post">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="update_profil">
            <div class="form-group">
                <label for="nama_lengkap">Nama Lengkap</label>
                <input type="text" id="nama_lengkap" name="nama_lengkap"
                       value="<?= e($userData['nama_lengkap']) ?>" required>
            </div>
            <div class="form-group">
                <label for="username_ro">Username <span style="color:var(--muted);font-weight:400;">(tidak dapat diubah)</span></label>
                <input type="text" id="username_ro" value="<?= e($userData['username']) ?>" disabled
                       style="background:var(--blush);color:var(--muted);">
            </div>
            <div class="form-group">
                <label for="email">Alamat Email</label>
                <input type="email" id="email" name="email"
                       value="<?= e($userData['email']) ?>" required>
            </div>
            <div class="form-group">
                <label for="no_hp">No. HP / WhatsApp</label>
                <input type="text" id="no_hp" name="no_hp"
                       value="<?= e($userData['no_hp'] ?? '') ?>" placeholder="08xxxxxxxxxx">
            </div>
            <div class="form-group">
                <label>Bergabung Sejak</label>
                <input type="text" value="<?= e(formatTanggal($userData['created_at'])) ?>" disabled
                       style="background:var(--blush);color:var(--muted);">
            </div>
            <button type="submit" class="btn btn-primary">Simpan Perubahan Profil</button>
        </form>
    </div>

    <!-- GANTI PASSWORD -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Ganti Password</h3>
        </div>
        <form method="post">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="ganti_password">
            <div class="form-group">
                <label for="password_lama">Password Lama</label>
                <input type="password" id="password_lama" name="password_lama"
                       placeholder="Masukkan password saat ini" required>
            </div>
            <div class="form-group">
                <label for="password_baru">Password Baru <span style="color:var(--muted);font-weight:400;">(min. 6 karakter)</span></label>
                <input type="password" id="password_baru" name="password_baru"
                       placeholder="Password baru Anda" required>
            </div>
            <div class="form-group">
                <label for="konfirmasi_baru">Ulangi Password Baru</label>
                <input type="password" id="konfirmasi_baru" name="konfirmasi_baru"
                       placeholder="Ketik ulang password baru" required>
            </div>
            <div class="alert alert-warning" style="margin-bottom:14px;">
                Setelah ganti password, Anda akan otomatis keluar dan diminta login ulang.
            </div>
            <button type="submit" class="btn btn-secondary">Simpan Password Baru</button>
        </form>

        <hr style="border:none;border-top:1px solid var(--border);margin:22px 0 16px;">

        <div class="card-header" style="margin-bottom:12px;">
            <h3 class="card-title">Aksi Akun</h3>
        </div>
        <div style="display:flex;gap:10px;flex-wrap:wrap;">
            <a href="konsultasi_input.php" class="btn btn-primary btn-sm">+ Konsultasi Baru</a>
            <a href="kendaraan.php" class="btn btn-outline btn-sm">Kelola Motor</a>
            <a href="riwayat.php" class="btn btn-outline btn-sm">Lihat Riwayat</a>
            <a href="logout.php" class="btn btn-danger btn-sm"
               onclick="return confirm('Yakin ingin keluar?')">Keluar Akun</a>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
