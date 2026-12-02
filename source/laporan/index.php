<?php

require __DIR__ . '/../config/database.php';
require __DIR__ . '/../includes/auth.php';
requireLogin();

if (!isRole('Admin') && !isRole('Pustakawan')) {
    http_response_code(403);
    $title = 'Akses Ditolak';
    require __DIR__ . '/../includes/header.php';
    echo '<div class="alert alert-danger"><h4 class="alert-heading">Akses Ditolak (403)</h4>'
        . '<p>Halaman laporan hanya untuk Admin dan Pustakawan.</p>'
        . '<a href="' . url('/dashboard.php') . '" class="btn btn-primary">Kembali ke Dashboard</a></div>';
    require __DIR__ . '/../includes/footer.php';
    exit;
}

$title = 'Laporan Peminjaman';
$hariIni = date('Y-m-d');
$dari = $_GET['dari'] ?? date('Y-m-01');
$sampai = $_GET['sampai'] ?? $hariIni;
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dari)) $dari = date('Y-m-01');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $sampai)) $sampai = $hariIni;
if ($dari > $sampai) $dari = $sampai;

$stmt = $pdo->prepare("SELECT COUNT(*) FROM peminjaman WHERE tanggal_pinjam BETWEEN ? AND ? AND status IN ('dipinjam','dikembalikan')");
$stmt->execute([$dari, $sampai]);
$jmlPinjam = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare('SELECT COUNT(*) FROM peminjaman WHERE tanggal_kembali BETWEEN ? AND ?');
$stmt->execute([$dari, $sampai]);
$jmlKembali = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare('SELECT COALESCE(SUM(denda),0) FROM peminjaman WHERE tanggal_kembali BETWEEN ? AND ?');
$stmt->execute([$dari, $sampai]);
$totalDenda = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare('SELECT COALESCE(SUM(denda),0) FROM peminjaman WHERE tanggal_kembali BETWEEN ? AND ? AND denda_lunas = 1');
$stmt->execute([$dari, $sampai]);
$dendaLunas = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare('SELECT COALESCE(SUM(denda),0) FROM peminjaman WHERE tanggal_kembali BETWEEN ? AND ? AND denda_lunas = 0');
$stmt->execute([$dari, $sampai]);
$dendaBelum = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare(
    "SELECT p.*, a.nama AS nama_anggota, a.nomor_anggota, b.judul AS judul_buku
     FROM peminjaman p
     JOIN anggota a ON a.id = p.anggota_id
     JOIN buku b ON b.id = p.buku_id
     WHERE p.tanggal_pinjam BETWEEN ? AND ? AND p.status IN ('dipinjam','dikembalikan')
     ORDER BY p.tanggal_pinjam DESC, p.created_at DESC"
);
$stmt->execute([$dari, $sampai]);
$daftar = $stmt->fetchAll();

require __DIR__ . '/../includes/header.php';
?>

<form class="d-flex flex-wrap gap-2 mb-3" method="get" action="<?= url('/laporan/index.php') ?>">
    <label class="form-label mb-0 align-self-center">Periode</label>
    <input type="date" name="dari" class="form-control" style="max-width: 170px;" value="<?= e($dari) ?>" required>
    <span class="align-self-center">sampai</span>
    <input type="date" name="sampai" class="form-control" style="max-width: 170px;" value="<?= e($sampai) ?>" required>
    <button class="btn btn-outline-secondary" type="submit"><i class="bi bi-search"></i> Tampilkan</button>
    <button type="button" class="btn btn-outline-secondary" onclick="window.print()"><i class="bi bi-printer"></i> Cetak</button>
</form>

<div class="desk mb-4">
    <section class="card desk-col">
        <div class="card-header">Peminjaman</div>
        <div class="card-body"><span class="desk-count"><?= $jmlPinjam ?></span></div>
    </section>
    <section class="card desk-col">
        <div class="card-header">Pengembalian</div>
        <div class="card-body"><span class="desk-count"><?= $jmlKembali ?></span></div>
    </section>
    <section class="card desk-col">
        <div class="card-header">Total Denda</div>
        <div class="card-body"><span class="desk-count" style="font-size: 1.25rem;"><?= rupiah($totalDenda) ?></span><br><small class="text-muted">Lunas <?= rupiah($dendaLunas) ?> · Belum lunas <?= rupiah($dendaBelum) ?></small></div>
    </section>
</div>

<p class="text-muted">Periode <?= tglIndo($dari) ?> sampai <?= tglIndo($sampai) ?>.</p>

<div class="card">
    <div class="card-body p-0">
        <table class="table table-striped table-hover mb-0">
            <thead><tr>
                <th>#</th><th>Anggota</th><th>Buku</th><th>Tgl Pinjam</th>
                <th>Jatuh Tempo</th><th>Tgl Kembali</th><th>Denda</th><th>Status Denda</th>
            </tr></thead>
            <tbody>
            <?php if (empty($daftar)): ?>
                <tr><td colspan="8"><div class="empty-state">
                    <p>Belum ada peminjaman pada periode ini.</p>
                </div></td></tr>
            <?php else: ?>
                <?php foreach ($daftar as $i => $row): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><?= e($row['nama_anggota']) ?><br><small class="text-muted"><?= e($row['nomor_anggota']) ?></small></td>
                    <td><?= e($row['judul_buku']) ?></td>
                    <td><?= tglIndo($row['tanggal_pinjam']) ?></td>
                    <td><?= tglIndo($row['tanggal_jatuh_tempo']) ?></td>
                    <td><?= tglIndo($row['tanggal_kembali']) ?></td>
                    <td><?= rupiah($row['denda']) ?></td>
                    <td><?php if ((int) $row['denda'] > 0): ?><?= (int) $row['denda_lunas'] === 1 ? 'Lunas' : 'Belum lunas' ?><?php else: ?>-<?php endif; ?></td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
