<?php

require __DIR__ . '/../config/database.php';
require __DIR__ . '/../includes/auth.php';
requirePermission($pdo, 'peminjaman.delete');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrf()) {
    setFlash('danger', 'Permintaan tidak valid.');
    redirect('/peminjaman/index.php');
}

$id = (int) ($_POST['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM peminjaman WHERE id = ?');
$stmt->execute([$id]);
$pinjam = $stmt->fetch();

if (!$pinjam) {
    setFlash('danger', 'Data peminjaman tidak ditemukan.');
    redirect('/peminjaman/index.php');
}

$pdo->beginTransaction();
try {
    if ($pinjam['status'] === 'dipinjam' && empty($pinjam['tanggal_kembali'])) {
        $pdo->prepare('UPDATE buku SET stok = stok + 1 WHERE id = ?')->execute([$pinjam['buku_id']]);
    }
    $pdo->prepare('DELETE FROM peminjaman WHERE id = ?')->execute([$id]);
    $pdo->commit();
    setFlash('success', 'Data peminjaman berhasil dihapus.');
} catch (Exception $e) {
    $pdo->rollBack();
    setFlash('danger', 'Gagal menghapus data peminjaman.');
}
redirect('/peminjaman/index.php');
