<?php

require __DIR__ . '/config/database.php';
require __DIR__ . '/includes/auth.php';

if (currentUser()) {
    redirect('/dashboard.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nomor    = strtoupper(trim($_POST['nomor_anggota'] ?? ''));
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $konfirmasi = $_POST['konfirmasi'] ?? '';

    $stmt = $pdo->prepare('SELECT * FROM anggota WHERE nomor_anggota = ?');
    $stmt->execute([$nomor]);
    $anggota = $stmt->fetch();

    if ($nomor === '' || $username === '') {
        $error = 'Nomor anggota dan username wajib diisi.';
    } elseif (!$anggota) {
        $error = 'Nomor anggota "' . $nomor . '" tidak ditemukan. Cek lagi nomor anggotamu.';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter.';
    } elseif ($password !== $konfirmasi) {
        $error = 'Konfirmasi password tidak sama.';
    } else {
        $cek = $pdo->prepare('SELECT COUNT(*) FROM users WHERE anggota_id = ?');
        $cek->execute([(int) $anggota['id']]);
        if ((int) $cek->fetchColumn() > 0) {
            $error = 'Nomor anggota "' . $nomor . '" sudah terdaftar. Login aja.';
        } else {
            $cek = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username = ?');
            $cek->execute([$username]);
            if ((int) $cek->fetchColumn() > 0) {
                $error = 'Username "' . $username . '" sudah dipakai.';
            } else {
                $role = $pdo->query("SELECT id FROM roles WHERE name = 'Anggota'")->fetch();
                $stmt = $pdo->prepare(
                    'INSERT INTO users (name, username, password, role_id, anggota_id) VALUES (?, ?, ?, ?, ?)'
                );
                $stmt->execute([
                    $anggota['nama'], $username, password_hash($password, PASSWORD_DEFAULT),
                    (int) $role['id'], (int) $anggota['id'],
                ]);
                setFlash('success', 'Pendaftaran berhasil. Login pakai akun barumu.');
                redirect('/login.php');
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar (Ruang Baca Pamulang)</title>
    <link rel="icon" type="image/svg+xml" href="<?= url('/assets/favicon.svg') ?>">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= url('/assets/css/app.css') ?>" rel="stylesheet">
</head>
<body>
<div class="login-page">
    <div class="login-panel">
        <span class="lib-brand"><i class="bi bi-book" aria-hidden="true"></i><span>Ruang Baca Pamulang<small>Sistem Informasi</small></span></span>
        <hr class="login-rule">
        <p>Daftar dengan nomor anggotamu, lalu pinjam buku dari katalog.</p>
        <p>Akun yang dibuat di sini hanya bisa melihat dan meminjam sebagai anggota.</p>
    </div>
    <div class="login-form-col">
        <div class="card login-card">
            <div class="card-body">
                <h1 class="font-display mb-1" style="font-size: 1.5rem;">Daftar sebagai anggota</h1>
                <p class="text-muted">Isi nomor anggota yang sudah terdaftar di perpustakaan.</p>
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?= e($error) ?></div>
                <?php endif; ?>
                <form method="post" action="<?= url('/register.php') ?>">
                    <div class="mb-3">
                        <label for="nomor_anggota" class="form-label">Nomor Anggota</label>
                        <input type="text" class="form-control" id="nomor_anggota" name="nomor_anggota" placeholder="mis. AG-020" required autofocus value="<?= e($_POST['nomor_anggota'] ?? '') ?>">
                    </div>
                    <div class="mb-3">
                        <label for="username" class="form-label">Username</label>
                        <input type="text" class="form-control" id="username" name="username" required value="<?= e($_POST['username'] ?? '') ?>">
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" class="form-control" id="password" name="password" required>
                        <div class="form-text">Minimal 6 karakter.</div>
                    </div>
                    <div class="mb-3">
                        <label for="konfirmasi" class="form-label">Konfirmasi Password</label>
                        <input type="password" class="form-control" id="konfirmasi" name="konfirmasi" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Daftar</button>
                </form>
                <hr>
                <p class="text-center mb-0">Sudah punya akun? <a href="<?= url('/login.php') ?>">Masuk</a></p>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
