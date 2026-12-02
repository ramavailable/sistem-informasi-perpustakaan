<?php

require __DIR__ . '/../config/database.php';
require __DIR__ . '/../includes/auth.php';
requireLogin();

$title = 'Ganti Password';
$user = currentUser();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $lama = $_POST['password_lama'] ?? '';
    $baru = $_POST['password_baru'] ?? '';
    $konfirmasi = $_POST['konfirmasi'] ?? '';

    $stmt = $pdo->prepare('SELECT password FROM users WHERE id = ?');
    $stmt->execute([(int) $user['id']]);
    $akun = $stmt->fetch();

    if (!verifyCsrf()) {
        $error = 'Permintaan tidak valid. Muat ulang halaman dan coba lagi.';
    } elseif (!$akun || !password_verify($lama, $akun['password'])) {
        $error = 'Password lama salah.';
    } elseif (strlen($baru) < 6) {
        $error = 'Password baru minimal 6 karakter.';
    } elseif ($baru !== $konfirmasi) {
        $error = 'Konfirmasi password baru tidak sama.';
    } else {
        $stmt = $pdo->prepare('UPDATE users SET password = ? WHERE id = ?');
        $stmt->execute([password_hash($baru, PASSWORD_DEFAULT), (int) $user['id']]);
        setFlash('success', 'Password berhasil diganti.');
        redirect('/dashboard.php');
    }
}

require __DIR__ . '/../includes/header.php';
?>

<div class="card" style="max-width: 520px;"><div class="card-body">
    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
    <form method="post" action="<?= url('/profil/ganti-password.php') ?>">
        <?= csrfField() ?>
        <div class="mb-3">
            <label for="password_lama" class="form-label">Password Lama *</label>
            <input type="password" name="password_lama" id="password_lama" class="form-control" required>
        </div>
        <div class="mb-3">
            <label for="password_baru" class="form-label">Password Baru *</label>
            <input type="password" name="password_baru" id="password_baru" class="form-control" required>
            <div class="form-text">Minimal 6 karakter.</div>
        </div>
        <div class="mb-3">
            <label for="konfirmasi" class="form-label">Konfirmasi Password Baru *</label>
            <input type="password" name="konfirmasi" id="konfirmasi" class="form-control" required>
        </div>
        <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Simpan Password Baru</button>
        <a href="<?= url('/dashboard.php') ?>" class="btn btn-secondary">Batal</a>
    </form>
</div></div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
