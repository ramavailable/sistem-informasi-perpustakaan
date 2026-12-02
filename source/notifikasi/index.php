<?php

require __DIR__ . '/../config/database.php';
require __DIR__ . '/../includes/auth.php';
requireLogin();

$title = 'Notifikasi';
$user = currentUser();

$stmt = $pdo->prepare('SELECT * FROM notifikasi WHERE user_id = ? ORDER BY dibuat_pada DESC, id DESC');
$stmt->execute([(int) $user['id']]);
$notifikasi = $stmt->fetchAll();

$pdo->prepare('UPDATE notifikasi SET dibaca = 1 WHERE user_id = ?')->execute([(int) $user['id']]);

require __DIR__ . '/../includes/header.php';
?>

<div class="card">
    <div class="card-body p-0">
        <?php if (empty($notifikasi)): ?>
            <div class="empty-state">
                <p>Belum ada notifikasi.</p>
                <p><a href="<?= url('/dashboard.php') ?>" class="btn btn-primary btn-sm">Kembali ke Dashboard</a></p>
            </div>
        <?php else: ?>
            <?php foreach ($notifikasi as $row): ?>
            <a href="<?= e(url($row['tautan'] ?: '/dashboard.php')) ?>" class="desk-row text-decoration-none<?= (int) $row['dibaca'] === 0 ? ' notif-belum' : '' ?>" style="padding: .8rem 1rem;">
                <span class="desk-row-main">
                    <strong><?= e($row['judul']) ?></strong>
                    <span class="desk-book"><?= e($row['pesan']) ?></span>
                </span>
                <span class="desk-meta"><?= tglIndo($row['dibuat_pada']) ?></span>
            </a>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
