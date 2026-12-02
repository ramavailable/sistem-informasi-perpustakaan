<?php

require __DIR__ . '/../config/database.php';
require __DIR__ . '/../includes/auth.php';
requireLogin();

$title = 'Bukti Peminjaman';
$user = currentUser();
$id = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare(
    'SELECT p.*, a.nama AS nama_anggota, a.nomor_anggota, b.judul AS judul_buku, b.penulis AS penulis_buku
     FROM peminjaman p
     JOIN anggota a ON a.id = p.anggota_id
     JOIN buku b ON b.id = p.buku_id
     WHERE p.id = ?'
);
$stmt->execute([$id]);
$row = $stmt->fetch();

if (!$row) {
    setFlash('danger', 'Data peminjaman tidak ditemukan.');
    redirect('/peminjaman/index.php');
}

if (isRole('Anggota') && (int) $row['anggota_id'] !== (int) ($user['anggota_id'] ?? 0)) {
    http_response_code(403);
    require __DIR__ . '/../includes/header.php';
    echo '<div class="alert alert-danger"><h4 class="alert-heading">Akses Ditolak (403)</h4>'
        . '<p>Struk ini bukan milikmu.</p>'
        . '<a href="' . url('/peminjaman/index.php') . '" class="btn btn-primary">Kembali ke Data Peminjaman</a></div>';
    require __DIR__ . '/../includes/footer.php';
    exit;
}

require __DIR__ . '/../includes/header.php';
?>

<div class="card struk-card" style="max-width: 560px;">
    <div class="card-body">
        <h2 class="font-display text-center mb-0" style="font-size: 1.4rem;">Ruang Baca Pamulang</h2>
        <p class="text-center text-muted mb-3">Universitas Pamulang · Bukti Peminjaman</p>
        <hr>
        <dl class="row mb-0">
            <dt class="col-sm-4">Nama anggota</dt>
            <dd class="col-sm-8"><?= e($row['nama_anggota']) ?></dd>
            <dt class="col-sm-4">Nomor anggota</dt>
            <dd class="col-sm-8"><span class="mono"><?= e($row['nomor_anggota']) ?></span></dd>
            <dt class="col-sm-4">Buku</dt>
            <dd class="col-sm-8"><strong><?= e($row['judul_buku']) ?></strong> · <?= e($row['penulis_buku']) ?></dd>
            <dt class="col-sm-4">Tanggal pinjam</dt>
            <dd class="col-sm-8"><?= $row['status'] === 'menunggu' ? '-' : tglIndo($row['tanggal_pinjam']) ?></dd>
            <dt class="col-sm-4">Jatuh tempo</dt>
            <dd class="col-sm-8"><?= $row['status'] === 'menunggu' ? '-' : tglIndo($row['tanggal_jatuh_tempo']) ?></dd>
            <dt class="col-sm-4">Tanggal kembali</dt>
            <dd class="col-sm-8"><?= tglIndo($row['tanggal_kembali']) ?></dd>
            <dt class="col-sm-4">Denda</dt>
            <dd class="col-sm-8"><?= rupiah($row['denda']) ?></dd>
            <dt class="col-sm-4">Status denda</dt>
            <dd class="col-sm-8"><?php if ((int) $row['denda'] > 0): ?><?= (int) $row['denda_lunas'] === 1 ? 'Lunas' : 'Belum lunas' ?><?php else: ?>-<?php endif; ?></dd>
            <dt class="col-sm-4">Tanggal cetak</dt>
            <dd class="col-sm-8"><?= tglIndo(date('Y-m-d')) ?></dd>
        </dl>
        <hr>
        <p class="text-muted small mb-0">Denda keterlambatan <?= rupiah(DENDA_PER_HARI) ?> per hari. Simpan bukti ini sebagai tanda terima peminjaman dan pengembalian.</p>
    </div>
</div>

<div class="mt-3 d-flex gap-2">
    <button type="button" class="btn btn-primary" onclick="window.print()"><i class="bi bi-printer"></i> Cetak</button>
    <a href="<?= url('/peminjaman/index.php') ?>" class="btn btn-secondary">Kembali</a>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
