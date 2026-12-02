<?php

require __DIR__ . '/../config/database.php';
require __DIR__ . '/../includes/auth.php';
requirePermission($pdo, 'pengembalian.process');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrf()) {
    setFlash('danger', 'Permintaan tidak valid.');
    redirect('/peminjaman/index.php');
}

$id = (int) ($_POST['id'] ?? 0);
$stmt = $pdo->prepare('SELECT id, denda FROM peminjaman WHERE id = ?');
$stmt->execute([$id]);
$pinjam = $stmt->fetch();

if (!$pinjam || (int) $pinjam['denda'] <= 0) {
    setFlash('danger', 'Data peminjaman tidak ditemukan atau tidak ada denda.');
    redirect('/peminjaman/index.php');
}

$pdo->prepare('UPDATE peminjaman SET denda_lunas = 1 WHERE id = ?')->execute([$id]);
setFlash('success', 'Denda ditandai lunas.');
redirect('/peminjaman/index.php');
