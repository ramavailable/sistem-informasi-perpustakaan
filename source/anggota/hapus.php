<?php

require __DIR__ . '/../config/database.php';
require __DIR__ . '/../includes/auth.php';
requirePermission($pdo, 'anggota.delete');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrf()) {
    setFlash('danger', 'Permintaan tidak valid.');
    redirect('/anggota/index.php');
}

$id = (int) ($_POST['id'] ?? 0);
$stmt = $pdo->prepare('SELECT nama FROM anggota WHERE id = ?');
$stmt->execute([$id]);
$anggota = $stmt->fetch();

if (!$anggota) {
    setFlash('danger', 'Data anggota tidak ditemukan.');
    redirect('/anggota/index.php');
}

try {
    $stmt = $pdo->prepare('DELETE FROM anggota WHERE id = ?');
    $stmt->execute([$id]);
    setFlash('success', 'Anggota "' . $anggota['nama'] . '" berhasil dihapus.');
} catch (PDOException $e) {
    
    setFlash('danger', 'Anggota tidak bisa dihapus karena masih ada riwayat peminjaman.');
}
redirect('/anggota/index.php');
