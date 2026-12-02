<?php

require __DIR__ . '/../config/database.php';
require __DIR__ . '/../includes/auth.php';
requirePermission($pdo, 'buku.view');

$title = 'Data Buku';
$cari = trim($_GET['cari'] ?? '');
$kategoriId = (int) ($_GET['kategori'] ?? 0);
$penulisFilter = trim($_GET['penulis'] ?? '');
$kategoriList = $pdo->query('SELECT id, nama FROM kategori ORDER BY nama')->fetchAll();
$warnaSampul = ['Fiksi' => 'hijau', 'Non-Fiksi' => 'tinta', 'Teknologi' => 'kuning', 'Sains' => 'bata', 'Sejarah' => 'hijau', 'Pendidikan' => 'tinta', 'Agama' => 'kuning', 'Komik' => 'bata', 'Biografi' => 'hijau', 'Ekonomi' => 'tinta', 'Hukum' => 'kuning', 'Kesehatan' => 'bata', 'Sastra' => 'hijau', 'Seni' => 'tinta', 'Filsafat' => 'kuning', 'Psikologi' => 'bata', 'Anak-anak' => 'hijau', 'Referensi' => 'tinta'];

$kondisi = [];
$params = [];
if ($cari !== '') {
    $kondisi[] = '(b.judul LIKE ? OR b.penulis LIKE ? OR k.nama LIKE ?)';
    $params[] = "%$cari%";
    $params[] = "%$cari%";
    $params[] = "%$cari%";
}
if ($kategoriId > 0) {
    $kondisi[] = 'b.kategori_id = ?';
    $params[] = $kategoriId;
}
if ($penulisFilter !== '') {
    $kondisi[] = 'b.penulis = ?';
    $params[] = $penulisFilter;
}
$sql = 'SELECT b.*, k.nama AS nama_kategori FROM buku b LEFT JOIN kategori k ON k.id = b.kategori_id';
if ($kondisi) $sql .= ' WHERE ' . implode(' AND ', $kondisi);
$sql .= ' ORDER BY b.judul';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$buku = $stmt->fetchAll();

$menungguBuku = [];
$dipinjamBuku = [];
$user = currentUser();
if (isRole('Anggota') && !empty($user['anggota_id'])) {
    $stmt = $pdo->prepare("SELECT buku_id FROM peminjaman WHERE anggota_id = ? AND status = 'menunggu'");
    $stmt->execute([(int) $user['anggota_id']]);
    $menungguBuku = $stmt->fetchAll(PDO::FETCH_COLUMN);
    $stmt = $pdo->prepare("SELECT buku_id FROM peminjaman WHERE anggota_id = ? AND status = 'dipinjam' AND tanggal_kembali IS NULL");
    $stmt->execute([(int) $user['anggota_id']]);
    $dipinjamBuku = $stmt->fetchAll(PDO::FETCH_COLUMN);
}

require __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <form class="d-flex flex-wrap gap-2" method="get" action="<?= url('/buku/index.php') ?>" style="max-width: 640px;">
        <select name="kategori" class="form-select" style="max-width: 180px;">
            <option value="0">Semua kategori</option>
            <?php foreach ($kategoriList as $k): ?>
            <option value="<?= (int) $k['id'] ?>"<?= $kategoriId === (int) $k['id'] ? ' selected' : '' ?>><?= e($k['nama']) ?></option>
            <?php endforeach; ?>
        </select>
        <input type="search" name="cari" class="form-control" style="max-width: 260px;" placeholder="Cari judul / penulis / kategori" value="<?= e($cari) ?>">
        <button class="btn btn-outline-secondary" type="submit"><i class="bi bi-search"></i> Cari</button>
        <?php if ($cari !== '' || $kategoriId > 0 || $penulisFilter !== ''): ?>
            <a href="<?= url('/buku/index.php') ?>" class="btn btn-outline-secondary">Reset</a>
        <?php endif; ?>
    </form>
    <?php if (can($pdo, 'buku.create')): ?>
        <a href="<?= url('/buku/tambah.php') ?>" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Tambah Buku</a>
    <?php endif; ?>
</div>

<div class="card">
    <div class="card-body p-0">
        <table class="table table-striped table-hover mb-0">
            <thead><tr>
                <th>#</th><th>Judul</th><th>Penulis</th><th>Penerbit</th>
                <th>Tahun</th><th>Kategori</th><th>Stok</th><th>Aksi</th>
            </tr></thead>
            <tbody>
            <?php if (empty($buku)): ?>
                <tr><td colspan="8"><div class="empty-state">
                    <p><?= ($cari !== '' || $kategoriId > 0 || $penulisFilter !== '') ? 'Tidak ada buku yang cocok dengan filter ini.' : 'Belum ada buku di katalog.' ?></p>
                    <?php if (can($pdo, 'buku.create')): ?>
                        <p><a href="<?= url('/buku/tambah.php') ?>" class="btn btn-primary btn-sm">Tambah Buku</a></p>
                    <?php endif; ?>
                </div></td></tr>
            <?php else: ?>
                <?php foreach ($buku as $i => $row): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td>
                        <div class="d-flex align-items-start gap-2">
                            <?php if (!empty($row['cover_url'])): $srcSampul = strpos($row['cover_url'], 'http') === 0 ? $row['cover_url'] : url('/' . ltrim($row['cover_url'], '/')); ?>
                                <img src="<?= e($srcSampul) ?>" class="cover-thumb" alt="Cover <?= e($row['judul']) ?>">
                            <?php else: $kelasSampul = $warnaSampul[$row['nama_kategori']] ?? 'tinta'; ?>
                                <span class="cover-css cover-<?= $kelasSampul ?>"><span class="cover-judul"><?= e(potong($row['judul'], 24)) ?></span><span class="cover-penulis"><?= e(potong($row['penulis'], 20)) ?></span></span>
                            <?php endif; ?>
                            <span><?= e($row['judul']) ?></span>
                        </div>
                    </td>
                    <td><a href="<?= url('/buku/index.php') ?>?penulis=<?= urlencode($row['penulis']) ?>"><?= e($row['penulis']) ?></a></td>
                    <td><?= e($row['penerbit']) ?></td>
                    <td><?= e($row['tahun']) ?></td>
                    <td><?= e($row['nama_kategori']) ?></td>
                    <td><?php if ((int) $row['stok'] > 0): ?><span class="mono"><?= (int) $row['stok'] ?></span> <span class="text-muted small">tersedia</span><?php else: ?><span class="stamp stamp-danger">Habis</span><?php endif; ?></td>
                    <td>
                        <?php if (can($pdo, 'buku.edit')): ?>
                            <a href="<?= url('/buku/edit.php') ?>?id=<?= (int) $row['id'] ?>" class="btn btn-sm btn-warning"><i class="bi bi-pencil"></i> Edit</a>
                        <?php endif; ?>
                        <?php if (can($pdo, 'buku.delete')): ?>
                            <form method="post" action="<?= url('/buku/hapus.php') ?>" class="d-inline" onsubmit="return confirm('Hapus buku &quot;<?= e($row['judul']) ?>&quot;?')">
                                <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                <?= csrfField() ?>
                                <button type="submit" class="btn btn-sm btn-danger"><i class="bi bi-trash"></i> Hapus</button>
                            </form>
                        <?php endif; ?>
                        <?php if (can($pdo, 'peminjaman.ajukan')): ?>
                            <?php if (in_array((int) $row['id'], $menungguBuku, true)): ?>
                                <span class="stamp stamp-primary">Menunggu</span>
                            <?php elseif (in_array((int) $row['id'], $dipinjamBuku, true)): ?>
                                <span class="stamp stamp-primary">Dipinjam</span>
                            <?php elseif ((int) $row['stok'] > 0): ?>
                                <a href="<?= url('/peminjaman/ajukan.php') ?>?buku_id=<?= (int) $row['id'] ?>" class="btn btn-sm btn-primary"><i class="bi bi-send"></i> Ajukan Pinjam</a>
                            <?php endif; ?>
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
