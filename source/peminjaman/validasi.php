<?php

require __DIR__ . '/../config/database.php';
require __DIR__ . '/../includes/auth.php';
requirePermission($pdo, 'peminjaman.validasi');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/dashboard.php');
}

$id = (int) ($_POST['id'] ?? 0);
$aksi = $_POST['aksi'] ?? '';
$alasan = trim($_POST['alasan'] ?? '');

$pdo->beginTransaction();
try {
    $stmt = $pdo->prepare('SELECT * FROM peminjaman WHERE id = ? AND status = \'menunggu\' FOR UPDATE');
    $stmt->execute([$id]);
    $pinjam = $stmt->fetch();
    if (!$pinjam) {
        throw new Exception('Pengajuan tidak ditemukan atau sudah diproses.');
    }

    if ($aksi === 'setujui') {
        
        $stmt = $pdo->prepare('SELECT stok, judul FROM buku WHERE id = ? FOR UPDATE');
        $stmt->execute([$pinjam['buku_id']]);
        $b = $stmt->fetch();
        if (!$b) {
            throw new Exception('Buku tidak ditemukan.');
        }
        if ((int) $b['stok'] <= 0) {
            throw new Exception('Stok buku "' . $b['judul'] . '" habis. Pengajuan tidak bisa disetujui.');
        }
        $stmt = $pdo->prepare(
            "SELECT COUNT(*) FROM peminjaman
             WHERE anggota_id = ? AND status = 'dipinjam' AND tanggal_kembali IS NULL
               AND tanggal_jatuh_tempo < CURDATE()"
        );
        $stmt->execute([$pinjam['anggota_id']]);
        if ((int) $stmt->fetchColumn() > 0) {
            throw new Exception('Anggota masih punya pinjaman terlambat. Pengajuan tidak bisa disetujui.');
        }
        $stmt = $pdo->prepare(
            "SELECT COUNT(*) FROM peminjaman
             WHERE anggota_id = ? AND status = 'dipinjam' AND tanggal_kembali IS NULL"
        );
        $stmt->execute([$pinjam['anggota_id']]);
        if ((int) $stmt->fetchColumn() >= MAX_PINJAM_AKTIF) {
            throw new Exception('Anggota sudah meminjam ' . MAX_PINJAM_AKTIF . ' buku (maks). Pengajuan tidak bisa disetujui.');
        }

        $tempo = date('Y-m-d', strtotime('+' . LAMA_PINJAM_HARI . ' days'));
        $stmt = $pdo->prepare(
            "UPDATE peminjaman SET status = 'dipinjam', tanggal_pinjam = CURDATE(),
             tanggal_jatuh_tempo = ? WHERE id = ?"
        );
        $stmt->execute([$tempo, $id]);
        $pdo->prepare('UPDATE buku SET stok = stok - 1 WHERE id = ?')->execute([$pinjam['buku_id']]);
        $stmt = $pdo->prepare('SELECT id FROM users WHERE anggota_id = ?');
        $stmt->execute([$pinjam['anggota_id']]);
        $penerima = $stmt->fetch();
        if ($penerima) {
            $stmt = $pdo->prepare(
                'INSERT INTO notifikasi (user_id, judul, pesan, tautan) VALUES (?, ?, ?, ?)'
            );
            $stmt->execute([
                (int) $penerima['id'], 'Pengajuan disetujui',
                'Pengajuan peminjaman buku "' . $b['judul'] . '" disetujui. Buku resmi dipinjam sampai ' . tglIndo($tempo) . '.',
                '/dashboard.php',
            ]);
        }
        $pdo->commit();
        setFlash('success', 'Pengajuan disetujui. Buku resmi dipinjam sampai ' . tglIndo($tempo) . '. Stok berkurang 1.');
    } elseif ($aksi === 'tolak') {
        if ($alasan === '') {
            throw new Exception('Alasan penolakan wajib diisi.');
        }
        $stmt = $pdo->prepare("UPDATE peminjaman SET status = 'ditolak', alasan_tolak = ? WHERE id = ?");
        $stmt->execute([$alasan, $id]);
        $stmt = $pdo->prepare('SELECT b.judul FROM buku b WHERE b.id = ?');
        $stmt->execute([$pinjam['buku_id']]);
        $b = $stmt->fetch();
        $stmt = $pdo->prepare('SELECT id FROM users WHERE anggota_id = ?');
        $stmt->execute([$pinjam['anggota_id']]);
        $penerima = $stmt->fetch();
        if ($penerima) {
            $stmt = $pdo->prepare(
                'INSERT INTO notifikasi (user_id, judul, pesan, tautan) VALUES (?, ?, ?, ?)'
            );
            $stmt->execute([
                (int) $penerima['id'], 'Pengajuan ditolak',
                'Pengajuan peminjaman buku "' . ($b['judul'] ?? '') . '" ditolak. Alasan: ' . $alasan,
                '/dashboard.php',
            ]);
        }
        $pdo->commit();
        setFlash('success', 'Pengajuan ditolak.');
    } else {
        throw new Exception('Aksi tidak dikenal.');
    }
} catch (Exception $e) {
    $pdo->rollBack();
    setFlash('danger', $e->getMessage());
}

redirect('/dashboard.php');
