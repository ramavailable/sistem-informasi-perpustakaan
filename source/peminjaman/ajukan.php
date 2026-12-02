<?php

require __DIR__ . '/../config/database.php';
require __DIR__ . '/../includes/auth.php';
requirePermission($pdo, 'peminjaman.ajukan');

$title = 'Ajukan Peminjaman';
$user = currentUser();
$anggotaId = (int) ($user['anggota_id'] ?? 0);
$bukuId = (int) ($_GET['buku_id'] ?? $_POST['buku_id'] ?? 0);
$error = '';

if ($anggotaId <= 0) {
    $error = 'Akun ini tidak terhubung ke data anggota. Hubungi Admin.';
    $buku = false;
} else {
    $stmt = $pdo->prepare(
        'SELECT b.*, k.nama AS nama_kategori FROM buku b
         LEFT JOIN kategori k ON k.id = b.kategori_id WHERE b.id = ?'
    );
    $stmt->execute([$bukuId]);
    $buku = $stmt->fetch();
    if (!$buku) {
        $error = 'Buku tidak ditemukan.';
    } elseif ((int) $buku['stok'] <= 0) {
        $error = 'Stok buku "' . $buku['judul'] . '" habis.';
    }
}

$pinjamAktif = 0;
if ($anggotaId > 0) {
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM peminjaman
         WHERE anggota_id = ? AND status = 'dipinjam' AND tanggal_kembali IS NULL"
    );
    $stmt->execute([$anggotaId]);
    $pinjamAktif = (int) $stmt->fetchColumn();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $buku) {
    
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM peminjaman
         WHERE anggota_id = ? AND buku_id = ? AND status = 'dipinjam' AND tanggal_kembali IS NULL"
    );
    $stmt->execute([$anggotaId, $bukuId]);
    $sudahPinjam = (int) $stmt->fetchColumn();

    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM peminjaman
         WHERE anggota_id = ? AND buku_id = ? AND status = 'menunggu'"
    );
    $stmt->execute([$anggotaId, $bukuId]);
    $sudahDiajukan = (int) $stmt->fetchColumn();

    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM peminjaman
         WHERE anggota_id = ? AND status = 'dipinjam' AND tanggal_kembali IS NULL
           AND tanggal_jatuh_tempo < CURDATE()"
    );
    $stmt->execute([$anggotaId]);
    $punyaTerlambat = (int) $stmt->fetchColumn();

    if ($sudahPinjam > 0) {
        $error = 'Kamu sedang meminjam buku ini.';
    } elseif ($sudahDiajukan > 0) {
        $error = 'Pengajuan untuk buku ini sudah menunggu persetujuan.';
    } elseif ($pinjamAktif >= MAX_PINJAM_AKTIF) {
        $error = 'Kamu sudah meminjam ' . $pinjamAktif . ' buku (maks ' . MAX_PINJAM_AKTIF . '). Kembalikan dulu satu buku.';
    } elseif ($punyaTerlambat > 0) {
        $error = 'Kamu masih punya pinjaman yang terlambat. Kembalikan dulu sebelum mengajukan lagi.';
    } elseif ((int) $buku['stok'] <= 0) {
        $error = 'Stok buku "' . $buku['judul'] . '" habis.';
    } else {
        $stmt = $pdo->prepare(
            'INSERT INTO peminjaman (anggota_id, buku_id, tanggal_pinjam, tanggal_jatuh_tempo, status)
             VALUES (?, ?, CURDATE(), DATE_ADD(CURDATE(), INTERVAL ' . LAMA_PINJAM_HARI . ' DAY), \'menunggu\')'
        );
        $stmt->execute([$anggotaId, $bukuId]);
        setFlash('success', 'Pengajuan peminjaman "' . $buku['judul'] . '" dikirim. Menunggu persetujuan pustakawan.');
        redirect('/dashboard.php');
    }
}

require __DIR__ . '/../includes/header.php';
?>

<div class="card"><div class="card-body">
    <?php if ($error): ?>
        <div class="alert alert-danger"><?= e($error) ?></div>
        <a href="<?= url('/buku/index.php') ?>" class="btn btn-secondary">Kembali ke Data Buku</a>
    <?php else: ?>
        <p>Pengajuan ini akan diperiksa pustakawan sebelum buku resmi dipinjam.</p>
        <dl class="row">
            <dt class="col-sm-3">Buku</dt>
            <dd class="col-sm-9"><strong><?= e($buku['judul']) ?></strong> · <?= e($buku['penulis']) ?></dd>
            <dt class="col-sm-3">Kategori</dt>
            <dd class="col-sm-9"><?= e($buku['nama_kategori'] ?? '-') ?></dd>
            <dt class="col-sm-3">Stok tersedia</dt>
            <dd class="col-sm-9"><?= (int) $buku['stok'] ?> buku</dd>
            <dt class="col-sm-3">Pemohon</dt>
            <dd class="col-sm-9"><?= e($user['name']) ?></dd>
            <dt class="col-sm-3">Sedang dipinjam</dt>
            <dd class="col-sm-9"><?= $pinjamAktif ?> dari maks <?= MAX_PINJAM_AKTIF ?> buku</dd>
        </dl>
        <p class="text-muted small">Pustakawan memeriksa: stok masih ada, kamu tidak punya pinjaman terlambat, dan jumlah pinjaman aktif belum mencapai batas.</p>
        <form method="post" action="<?= url('/peminjaman/ajukan.php') ?>">
            <input type="hidden" name="buku_id" value="<?= (int) $bukuId ?>">
            <button type="submit" class="btn btn-primary"><i class="bi bi-send"></i> Ajukan Pinjam</button>
            <a href="<?= url('/buku/index.php') ?>" class="btn btn-secondary">Batal</a>
        </form>
    <?php endif; ?>
</div></div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
