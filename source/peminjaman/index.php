<?php

require __DIR__ . '/../config/database.php';
require __DIR__ . '/../includes/auth.php';
requirePermission($pdo, 'peminjaman.view');

$title = 'Data Peminjaman';
$user = currentUser();
$filter = $_GET['status'] ?? 'semua';
$q = trim($_GET['q'] ?? '');

$sql = 'SELECT p.*, a.nama AS nama_anggota, a.nomor_anggota, b.judul AS judul_buku
        FROM peminjaman p
        JOIN anggota a ON a.id = p.anggota_id
        JOIN buku b ON b.id = p.buku_id';
$where = [];
$params = [];

if (isRole('Anggota') && !empty($user['anggota_id'])) {
    $where[] = 'p.anggota_id = ?';
    $params[] = $user['anggota_id'];
}
if ($q !== '') {
    $where[] = '(a.nama LIKE ? OR b.judul LIKE ?)';
    $params[] = "%$q%";
    $params[] = "%$q%";
}
if ($filter === 'menunggu') {
    $where[] = "p.status = 'menunggu'";
} elseif ($filter === 'dipinjam') {
    $where[] = "p.status = 'dipinjam' AND p.tanggal_kembali IS NULL AND p.tanggal_jatuh_tempo >= CURDATE()";
} elseif ($filter === 'terlambat') {
    $where[] = "p.status = 'dipinjam' AND p.tanggal_kembali IS NULL AND p.tanggal_jatuh_tempo < CURDATE()";
} elseif ($filter === 'dikembalikan') {
    $where[] = 'p.tanggal_kembali IS NOT NULL';
}
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY p.created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$peminjaman = $stmt->fetchAll();

require __DIR__ . '/../includes/header.php';
?>

<form class="d-flex mb-3" method="get" action="<?= url('/peminjaman/index.php') ?>" style="max-width: 520px;">
    <input type="hidden" name="status" value="<?= e($filter) ?>">
    <input type="search" name="q" class="form-control me-2" placeholder="Cari nama anggota / judul buku" value="<?= e($q) ?>">
    <button class="btn btn-outline-secondary" type="submit"><i class="bi bi-search"></i> Cari</button>
    <?php if ($q !== ''): ?>
        <a href="<?= url('/peminjaman/index.php') ?>?status=<?= e($filter) ?>" class="btn btn-outline-secondary ms-2">Reset</a>
    <?php endif; ?>
</form>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div class="btn-group" role="group">
        <a href="<?= url('/peminjaman/index.php') ?>?status=semua<?= $q !== '' ? '&amp;q=' . urlencode($q) : '' ?>" class="btn btn-outline-secondary <?= $filter === 'semua' ? 'active' : '' ?>">Semua</a>
        <a href="<?= url('/peminjaman/index.php') ?>?status=menunggu<?= $q !== '' ? '&amp;q=' . urlencode($q) : '' ?>" class="btn btn-outline-primary <?= $filter === 'menunggu' ? 'active' : '' ?>">Menunggu</a>
        <a href="<?= url('/peminjaman/index.php') ?>?status=dipinjam<?= $q !== '' ? '&amp;q=' . urlencode($q) : '' ?>" class="btn btn-outline-primary <?= $filter === 'dipinjam' ? 'active' : '' ?>">Dipinjam</a>
        <a href="<?= url('/peminjaman/index.php') ?>?status=terlambat<?= $q !== '' ? '&amp;q=' . urlencode($q) : '' ?>" class="btn btn-outline-danger <?= $filter === 'terlambat' ? 'active' : '' ?>">Terlambat</a>
        <a href="<?= url('/peminjaman/index.php') ?>?status=dikembalikan<?= $q !== '' ? '&amp;q=' . urlencode($q) : '' ?>" class="btn btn-outline-success <?= $filter === 'dikembalikan' ? 'active' : '' ?>">Dikembalikan</a>
    </div>
    <?php if (can($pdo, 'peminjaman.create')): ?>
        <a href="<?= url('/peminjaman/tambah.php') ?>" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Tambah Peminjaman</a>
    <?php endif; ?>
</div>

<div class="card">
    <div class="card-body p-0">
        <table class="table table-striped table-hover mb-0">
            <thead><tr>
                <th>#</th><th>Anggota</th><th>Buku</th><th>Tgl Pinjam</th>
                <th>Jatuh Tempo</th><th>Tgl Kembali</th><th>Denda</th><th>Status</th><th>Aksi</th>
            </tr></thead>
            <tbody>
            <?php if (empty($peminjaman)): ?>
                <tr><td colspan="9"><div class="empty-state">
                    <p>Belum ada peminjaman untuk filter ini.</p>
                    <?php if (can($pdo, 'peminjaman.create')): ?>
                        <p><a href="<?= url('/peminjaman/tambah.php') ?>" class="btn btn-primary btn-sm">Tambah Peminjaman</a></p>
                    <?php endif; ?>
                </div></td></tr>
            <?php else: ?>
                <?php foreach ($peminjaman as $i => $row): $st = statusPeminjaman($row); ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><?= e($row['nama_anggota']) ?><br><small class="text-muted"><?= e($row['nomor_anggota']) ?></small></td>
                    <td><?= e($row['judul_buku']) ?></td>
                    <td><?= $row['status'] === 'menunggu' ? '-' : tglIndo($row['tanggal_pinjam']) ?></td>
                    <td><?= $row['status'] === 'menunggu' ? '-' : tglIndo($row['tanggal_jatuh_tempo']) ?></td>
                    <td><?= tglIndo($row['tanggal_kembali']) ?></td>
                    <td><?= rupiah($row['denda']) ?><?php if ((int) $row['denda'] > 0): ?><br><span class="badge <?= (int) $row['denda_lunas'] === 1 ? 'bg-success' : 'bg-warning' ?>"><?= (int) $row['denda_lunas'] === 1 ? 'Lunas' : 'Belum lunas' ?></span><?php endif; ?></td>
                    <td><span class="stamp stamp-<?= $st['class'] ?>"><?= $st['label'] ?></span><?php if ($row['status'] === 'ditolak' && !empty($row['alasan_tolak'])): ?><br><small class="text-muted"><?= e($row['alasan_tolak']) ?></small><?php endif; ?></td>
                    <td>
                        <?php if ($row['status'] !== 'menunggu' && $row['status'] !== 'ditolak'): ?>
                            <a href="<?= url('/peminjaman/struk.php') ?>?id=<?= (int) $row['id'] ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-printer"></i> Cetak struk</a>
                        <?php endif; ?>
                        <?php if (can($pdo, 'pengembalian.process') && (int) $row['denda'] > 0 && (int) $row['denda_lunas'] === 0 && !empty($row['tanggal_kembali'])): ?>
                            <form method="post" action="<?= url('/peminjaman/tandai-lunas.php') ?>" class="d-inline">
                                <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                <?= csrfField() ?>
                                <button type="submit" class="btn btn-sm btn-success"><i class="bi bi-check-lg"></i> Tandai lunas</button>
                            </form>
                        <?php endif; ?>
                        <?php if (can($pdo, 'peminjaman.edit') && $row['status'] === 'dipinjam' && empty($row['tanggal_kembali'])): ?>
                            <a href="<?= url('/peminjaman/edit.php') ?>?id=<?= (int) $row['id'] ?>" class="btn btn-sm btn-warning"><i class="bi bi-pencil"></i> Edit</a>
                        <?php endif; ?>
                        <?php if (can($pdo, 'pengembalian.process') && $row['status'] === 'dipinjam' && empty($row['tanggal_kembali'])): ?>
                            <a href="<?= url('/pengembalian/index.php') ?>?kembalikan=<?= (int) $row['id'] ?>" class="btn btn-sm btn-success"><i class="bi bi-arrow-return-left"></i> Kembalikan</a>
                        <?php endif; ?>
                        <?php if (can($pdo, 'peminjaman.delete')): ?>
                            <form method="post" action="<?= url('/peminjaman/hapus.php') ?>" class="d-inline" onsubmit="return confirm('Hapus data peminjaman ini?')">
                                <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                <?= csrfField() ?>
                                <button type="submit" class="btn btn-sm btn-danger"><i class="bi bi-trash"></i> Hapus</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
